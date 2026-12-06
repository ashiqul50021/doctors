<?php

namespace App\Http\Controllers;

use App\Models\HealthPackage;
use App\Models\PackageBooking;
use App\Models\Patient;
use App\Models\PartnerHospital;
use App\Support\HealthCardSchema;
use Modules\Agents\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Health package: pick district/area → partner hospital → invoice. Payment is made at the hospital. */
class PackageBookingController extends Controller
{
    public function __construct()
    {
        HealthCardSchema::ensure();
    }

    private function patient(): Patient
    {
        $user = Auth::user();

        return $user->patient ?: Patient::create(['user_id' => $user->id, 'address' => '']);
    }

    /** An agent's code: his personal coupon code or his referral code. */
    private function agentFromCode(string $code): ?Agent
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        $coupon = \App\Models\Coupon::where('code', $code)->whereNotNull('agent_id')->first();
        if ($coupon && $coupon->isValid()) {
            $agent = Agent::where('id', $coupon->agent_id)->where('status', 'active')->first();
            if ($agent) {
                return $agent;
            }
        }

        return Agent::where('referral_code', $code)->where('status', 'active')->first();
    }

    /** Code typed by the patient, else the one saved from an agent's link. */
    private function codeFrom(?string $typed): string
    {
        return trim((string) ($typed ?: session('ref_code') ?: request()->cookie('ref_code')));
    }

    /** Public: search box (District, Area) and the matching partner hospitals. */
    public function search(Request $request, HealthPackage $healthPackage)
    {
        abort_unless($healthPackage->is_active, 404);

        // Only the hospitals added to THIS package (Admin → Package Hospital).
        $links = $healthPackage->packageHospitals()->get()
            ->filter(fn ($l) => $l->hospital && $l->hospital->is_active && trim((string) $l->hospital->district) !== '')
            ->sortBy(fn ($l) => $l->hospital->name)->values();
        $areas = $links->groupBy(fn ($l) => $l->hospital->district)
            ->map(fn ($g) => $g->map(fn ($l) => $l->hospital->area)->filter()->unique()->sort()->values())->sortKeys();

        $district = trim((string) $request->query('district', ''));
        $area = trim((string) $request->query('area', ''));
        $hospitals = null;
        if ($request->has('search') && $district !== '') {
            $hospitals = $links->filter(fn ($l) => $l->hospital->district === $district && ($area === '' || $l->hospital->area === $area))
                ->map(function ($l) {
                    $l->hospital->setRelation('pkgDoctors', collect($l->doctorList())->map(fn ($d) => (object) $d));

                    return $l->hospital;
                })->values();
        }

        if (!Auth::check()) {
            session(['url.intended' => $request->fullUrl()]);
        }

        $code = $this->codeFrom($request->query('ref'));
        $refAgent = $this->agentFromCode($code);

        return view('frontend.health-package-book', [
            'package' => $healthPackage,
            'amounts' => $healthPackage->invoiceAmounts($refAgent !== null),
            'doctorsOf' => fn ($h) => $h->pkgDoctors ?? collect(),
            'areas' => $areas,
            'district' => $district,
            'area' => $area,
            'hospitals' => $hospitals,
            'refCode' => $code,
            'refAgent' => $refAgent,
        ]);
    }

    private function linkOrFail(HealthPackage $healthPackage, PartnerHospital $hospital): \App\Models\HealthPackageHospital
    {
        abort_unless($healthPackage->is_active && $hospital->is_active, 404);

        // This hospital must be part of this package.
        return \App\Models\HealthPackageHospital::where('health_package_id', $healthPackage->id)
            ->where('partner_hospital_id', $hospital->id)->firstOrFail();
    }

    /** Step 3: like an offline appointment — name, mobile, optional email. */
    public function form(Request $request, HealthPackage $healthPackage, PartnerHospital $hospital)
    {
        $link = $this->linkOrFail($healthPackage, $hospital);
        $code = $this->codeFrom($request->query('ref'));
        $agent = $this->agentFromCode($code);
        $user = Auth::user();
        $patient = $user && $user->role === 'patient' ? $user->patient : null;

        return view('frontend.package-book-form', [
            'package' => $healthPackage,
            'hospital' => $hospital,
            'doctors' => $link->doctorList(),
            'amounts' => $healthPackage->invoiceAmounts($agent !== null),
            'refCode' => $code,
            'refAgent' => $agent,
            'prefill' => [
                'name' => old('patient_name', $user && $user->role === 'patient' ? $user->name : ''),
                'phone' => old('phone', optional($patient)->phone),
                'email' => old('email', $user && $user->role === 'patient' ? \App\Support\HealthCardNotifier::realEmail($user->email) : ''),
            ],
        ]);
    }

    /** The patient account of this mobile number, or a new one made automatically (same as offline appointments). */
    private function patientFor(string $name, string $phone, ?string $email): Patient
    {
        $patient = \App\Support\AutoAccount::findPatientByPhone($phone);
        if ($patient) {
            return $patient;
        }
        $user = \App\Support\AutoAccount::createPatientUser($name, $phone, $email, 'patient');

        return $user->patient ?: Patient::create(['user_id' => $user->id, 'phone' => $phone, 'address' => '']);
    }

    /** Confirm: create the invoice in this person's name. No login needed. */
    public function store(Request $request, HealthPackage $healthPackage, PartnerHospital $hospital)
    {
        $link = $this->linkOrFail($healthPackage, $hospital);

        $data = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function ($attr, $value, $fail) {
                $n = strlen(\App\Support\AutoAccount::normalizePhone($value));
                if ($n < 10 || $n > 15) {
                    $fail('সঠিক মোবাইল নম্বর দিন।');
                }
            }],
            'email' => ['nullable', 'email', 'max:255'],
            'referral_code' => ['nullable', 'string', 'max:50'],
        ], [
            'patient_name.required' => 'রোগীর নাম লিখুন।',
            'phone.required' => 'মোবাইল নম্বর লিখুন।',
            'email.email' => 'ইমেইল ঠিকমতো লিখুন।',
        ]);

        $phone = \App\Support\AutoAccount::normalizePhone($data['phone']);
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            return back()->withInput()->withErrors(['phone' => 'সঠিক মোবাইল নম্বর দিন।']);
        }
        $tests = $healthPackage->testList();
        if (!$tests) {
            return back()->withInput()->with('error', 'এই প্যাকেজে এখনো টেস্টের তালিকা দেওয়া হয়নি।');
        }

        $name = trim($data['patient_name']);
        $email = trim((string) ($data['email'] ?? '')) ?: null;
        $patient = $this->patientFor($name, $phone, $email);

        // A valid agent code (coupon or referral) = that agent earns it, and the patient gets the package's coupon discount.
        $code = $this->codeFrom($data['referral_code'] ?? null);
        $agent = $this->agentFromCode($code);
        if ($agent && ($agent->user_id === $patient->user_id || $agent->user_id === Auth::id())) {
            $agent = null;   // no earning or discount from your own booking
        }
        $couponUsed = $agent !== null;

        // The same person, package and hospital with an invoice not yet billed: show that one again.
        $open = PackageBooking::where('patient_id', $patient->id)
            ->where('health_package_id', $healthPackage->id)
            ->where('partner_hospital_id', $hospital->id)
            ->whereNull('cancelled_at')->whereNull('redemption_id')->latest()->first();
        if ($open) {
            return redirect($open->url())->with('success', 'এই প্যাকেজের ইনভয়েস আগেই তৈরি করা আছে।');
        }

        // No code: the agent of the patient's own Health Card (earns, but no coupon discount).
        if (!$agent) {
            $card = \App\Models\HealthCard::with('agent')->where('patient_id', $patient->id)->where('status', 'approved')->latest('id')->first();
            $agent = $card && $card->isActive() && $card->agent && $card->agent->status === 'active' ? $card->agent : null;
        }

        $booking = PackageBooking::create([
            'agent_id' => $agent?->id,
            'coupon_code' => $couponUsed ? $code : null,
            'doctors' => $link->doctorList(),
            'invoice_no' => PackageBooking::newInvoiceNo(),
            'health_package_id' => $healthPackage->id,
            'partner_hospital_id' => $hospital->id,
            'patient_id' => $patient->id,
            'contact_name' => $name,
            'contact_phone' => $phone,
            'contact_email' => $email,
            'package_title' => $healthPackage->title,
            'tests' => $tests,
        ] + $healthPackage->invoiceAmounts($couponUsed));

        $realEmail = \App\Support\HealthCardNotifier::realEmail($email);
        if ($realEmail) {
            try {
                \Illuminate\Support\Facades\Mail::raw(
                    "প্রিয় {$name},\n\n{$booking->package_title} প্যাকেজের ইনভয়েস {$booking->invoice_no} তৈরি হয়েছে ({$hospital->name})।\n" .
                    'হাসপাতালে মোট পরিশোধযোগ্য: ৳' . number_format((float) $booking->total_payable, 2) . "\n\nইনভয়েস দেখতে, প্রিন্ট বা PDF করতে:\n" . $booking->url(),
                    fn ($m) => $m->to($realEmail)->subject('আপনার হেলথ প্যাকেজ ইনভয়েস - ' . $booking->invoice_no)
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect($booking->url())->with('success', 'ইনভয়েস তৈরি হয়েছে। PDF সেভ বা প্রিন্ট করে হাসপাতালে দেখান।');
    }

    private function byToken(string $token): PackageBooking
    {
        abort_unless(strlen($token) === 40, 404);

        return PackageBooking::with(['hospital', 'redemption', 'patient.user'])->where('token', $token)->firstOrFail();
    }

    /** Public invoice page: the secret link is the key. */
    public function invoice(string $token)
    {
        $booking = $this->byToken($token);
        $user = Auth::user();
        $ownerView = $user && $user->role === 'patient' && $user->patient && $user->patient->id === $booking->patient_id;

        return view('frontend.package-booking', ['booking' => $booking, 'patient' => $booking->patient, 'ownerView' => $ownerView]);
    }

    public function cancel(string $token)
    {
        $booking = $this->byToken($token);
        if ($booking->stage() !== 'booked') {
            return back()->with('error', 'হাসপাতাল বিল করার পর আর বাতিল করা যায় না।');
        }
        $booking->update(['cancelled_at' => now()]);

        return redirect($booking->url())->with('success', 'ইনভয়েস বাতিল হয়েছে।');
    }

    /** The patient confirms the amount the hospital billed (payment is done at the hospital). */
    public function confirm(string $token)
    {
        $booking = $this->byToken($token);
        $r = $booking->redemption;
        if (!$r || $r->status !== 'pending') {
            return back()->with('error', 'এই বিলটি এখন নিশ্চিত করার অপেক্ষায় নেই।');
        }
        $r->update(['status' => 'verified', 'verified_at' => now(), 'dispute_reason' => null]);

        return back()->with('success', 'ধন্যবাদ, পেমেন্ট নিশ্চিত হয়েছে।');
    }

    public function dispute(Request $request, string $token)
    {
        $booking = $this->byToken($token);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $r = $booking->redemption;
        if (!$r || !in_array($r->status, ['pending', 'verified'], true) || $r->received_at) {
            return back()->with('error', 'এখন আর আপত্তি জানানো যাবে না।');
        }
        $r->update(['status' => 'disputed', 'dispute_reason' => $data['reason']]);

        return back()->with('success', 'আপনার আপত্তি Admin এর কাছে পৌঁছেছে। আমরা যাচাই করে জানাব।');
    }

    /** Logged-in patient: all his invoices. */
    public function index()
    {
        $patient = $this->patient();
        $bookings = PackageBooking::with(['hospital', 'redemption'])->where('patient_id', $patient->id)->latest()->get();

        return view('frontend.package-bookings', compact('patient', 'bookings'));
    }

    public function show(PackageBooking $booking)
    {
        abort_unless($booking->patient_id === $this->patient()->id, 403);

        return redirect($booking->url());
    }
}
