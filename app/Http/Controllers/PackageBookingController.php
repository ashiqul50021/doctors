<?php

namespace App\Http\Controllers;

use App\Models\HealthPackage;
use App\Models\PackageBooking;
use App\Models\Patient;
use App\Models\PartnerHospital;
use App\Support\HealthCardSchema;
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

    /** Public: search box (District, Area) and the matching partner hospitals. */
    public function search(Request $request, HealthPackage $healthPackage)
    {
        abort_unless($healthPackage->is_active, 404);

        $all = PartnerHospital::active()->whereNotNull('district')->where('district', '!=', '')->orderBy('name')->get();
        $areas = $all->groupBy('district')->map(fn ($g) => $g->pluck('area')->filter()->unique()->sort()->values())->sortKeys();

        $district = trim((string) $request->query('district', ''));
        $area = trim((string) $request->query('area', ''));
        $hospitals = null;
        if ($request->has('search') && $district !== '') {
            $hospitals = $all->where('district', $district)
                ->when($area !== '', fn ($c) => $c->where('area', $area))
                ->values();
        }

        if (!Auth::check()) {
            session(['url.intended' => $request->fullUrl()]);
        }

        return view('frontend.health-package-book', [
            'package' => $healthPackage,
            'amounts' => $healthPackage->invoiceAmounts(),
            'areas' => $areas,
            'district' => $district,
            'area' => $area,
            'hospitals' => $hospitals,
        ]);
    }

    /** Patient picked a hospital: create the invoice. */
    public function store(HealthPackage $healthPackage, PartnerHospital $hospital)
    {
        abort_unless($healthPackage->is_active && $hospital->is_active, 404);

        $tests = $healthPackage->testList();
        if (!$tests) {
            return back()->with('error', 'এই প্যাকেজে এখনো টেস্টের তালিকা দেওয়া হয়নি।');
        }
        $patient = $this->patient();
        $a = $healthPackage->invoiceAmounts();

        // Same package at the same hospital that is still open: reuse it instead of making duplicates.
        $open = PackageBooking::where('patient_id', $patient->id)
            ->where('health_package_id', $healthPackage->id)
            ->where('partner_hospital_id', $hospital->id)
            ->whereNull('cancelled_at')->whereNull('redemption_id')->latest()->first();
        if ($open) {
            return redirect()->route('patient.package.booking.show', $open->id);
        }

        $booking = PackageBooking::create([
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
