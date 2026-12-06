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

    private function own(PackageBooking $booking): Patient
    {
        $patient = $this->patient();
        abort_unless($booking->patient_id === $patient->id, 403);

        return $patient;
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

    /** Patient picked a hospital: create the invoice. */
    public function store(Request $request, HealthPackage $healthPackage, PartnerHospital $hospital)
    {
        abort_unless($healthPackage->is_active && $hospital->is_active, 404);

        $link = \App\Models\HealthPackageHospital::where('health_package_id', $healthPackage->id)->where('partner_hospital_id', $hospital->id)->first();
        if (!$link) {
            abort(404);   // this hospital is not part of this package
        }

        $tests = $healthPackage->testList();
        if (!$tests) {
            return back()->with('error', 'এই প্যাকেজে এখনো টেস্টের তালিকা দেওয়া হয়নি।');
        }
        $patient = $this->patient();
        // A valid agent code (coupon or referral) = that agent earns it, and the patient gets the package's coupon discount.
        $code = $this->codeFrom($request->input('referral_code'));
        $agent = $this->agentFromCode($code);
        if ($agent && $agent->user_id === Auth::id()) {
            $agent = null;   // no earning or discount from your own booking
        }
        $a = $healthPackage->invoiceAmounts($agent !== null);
        $doctors = $link->doctorList();

        // Same package at the same hospital that is still open: reuse it instead of making duplicates.
        $open = PackageBooking::where('patient_id', $patient->id)
            ->where('health_package_id', $healthPackage->id)
            ->where('partner_hospital_id', $hospital->id)
            ->whereNull('cancelled_at')->whereNull('redemption_id')->latest()->first();
        if ($open) {
            return redirect()->route('patient.package.booking.show', $open->id);
        }

        $couponUsed = $agent !== null;
        // No code: the agent of the patient's own Health Card (earns, but no coupon discount).
        if (!$agent) {
            $card = \App\Models\HealthCard::with('agent')->where('patient_id', $patient->id)->where('status', 'approved')->latest('id')->first();
            $agent = $card && $card->isActive() && $card->agent && $card->agent->status === 'active' ? $card->agent : null;
        }

        $booking = PackageBooking::create([
            'agent_id' => $agent?->id,
            'coupon_code' => $couponUsed ? $code : null,
            'doctors' => $doctors,
            'invoice_no' => PackageBooking::newInvoiceNo(),
            'health_package_id' => $healthPackage->id,
            'partner_hospital_id' => $hospital->id,
            'patient_id' => $patient->id,
            'package_title' => $healthPackage->title,
            'tests' => $tests,
        ] + $a);

        return redirect()->route('patient.package.booking.show', $booking->id)->with('success', 'ইনভয়েস তৈরি হয়েছে। প্রিন্ট/PDF করে হাসপাতালে দেখান।');
    }

    public function index()
    {
        $patient = $this->patient();
        $bookings = PackageBooking::with(['hospital', 'redemption'])->where('patient_id', $patient->id)->latest()->get();

        return view('frontend.package-bookings', compact('patient', 'bookings'));
    }

    public function show(PackageBooking $booking)
    {
        $patient = $this->own($booking);
        $booking->load(['hospital', 'redemption']);

        return view('frontend.package-booking', compact('patient', 'booking'));
    }

    public function cancel(PackageBooking $booking)
    {
        $this->own($booking);
        if ($booking->stage() !== 'booked') {
            return back()->with('error', 'হাসপাতাল বিল করার পর আর বাতিল করা যায় না।');
        }
        $booking->update(['cancelled_at' => now()]);

        return redirect()->route('patient.package.bookings')->with('success', 'ইনভয়েস বাতিল হয়েছে।');
    }

    /** The patient confirms the amount the hospital billed (payment is done at the hospital). */
    public function confirm(PackageBooking $booking)
    {
        $this->own($booking);
        $r = $booking->redemption;
        if (!$r || $r->status !== 'pending') {
            return back()->with('error', 'এই বিলটি এখন নিশ্চিত করার অপেক্ষায় নেই।');
        }
        $r->update(['status' => 'verified', 'verified_at' => now(), 'dispute_reason' => null]);

        return back()->with('success', 'ধন্যবাদ, পেমেন্ট নিশ্চিত হয়েছে।');
    }

    public function dispute(Request $request, PackageBooking $booking)
    {
        $this->own($booking);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $r = $booking->redemption;
        if (!$r || !in_array($r->status, ['pending', 'verified'], true) || $r->received_at) {
            return back()->with('error', 'এখন আর আপত্তি জানানো যাবে না।');
        }
        $r->update(['status' => 'disputed', 'dispute_reason' => $data['reason']]);

        return back()->with('success', 'আপনার আপত্তি Admin এর কাছে পৌঁছেছে। আমরা যাচাই করে জানাব।');
    }
}
