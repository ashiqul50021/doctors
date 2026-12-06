<?php

namespace App\Http\Controllers\Hospital;

use App\Http\Controllers\Controller;
use App\Models\HealthCard;
use App\Models\HospitalRedemption;
use App\Models\PackageBooking;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Hospital reception: find a card holder, enter the bill, watch the patient confirm it. */
class PortalController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    private function hospital(): PartnerHospital
    {
        $hospital = PartnerHospital::where('user_id', Auth::id())->first();
        abort_unless($hospital && $hospital->is_active, 403, 'এই অ্যাকাউন্টের সাথে কোনো সচল হাসপাতাল যুক্ত নেই।');

        return $hospital;
    }

    /** Pasted QR link, card number, or just the digits. */
    private function findCard(string $q): ?HealthCard
    {
        $q = trim($q);
        if ($q === '') {
            return null;
        }
        if (preg_match('~/card/([A-Za-z0-9]{40})~', $q, $m)) {
            return HealthCard::with('patient.user')->where('token', $m[1])->first();
        }

        return HealthCard::with('patient.user')->where('card_number', strtoupper($q))->first();
    }

    public function index(Request $request)
    {
        $hospital = $this->hospital();
        $q = trim((string) $request->query('q', ''));
        $card = null;
        $error = null;

        if ($q !== '') {
            $card = $this->findCard($q);
            if (!$card || !$card->isActive() || !$card->patient || !$card->patient->user) {
                $card = null;
                $error = 'এই নম্বরে কোনো সচল Health Card পাওয়া যায়নি।';
            }
        }

        // Health package invoice lookup (Step 0)
        $inv = trim((string) $request->query('inv', ''));
        $invBooking = null;
        $invError = null;
        if ($inv !== '') {
            $invBooking = PackageBooking::with(['patient.user', 'redemption'])
                ->where('partner_hospital_id', $hospital->id)
                ->where('invoice_no', strtoupper($inv))->first();
            if (!$invBooking || $invBooking->cancelled_at) {
                $invBooking = null;
                $invError = 'এই ইনভয়েস নম্বরে এই হাসপাতালের কোনো প্যাকেজ বুকিং পাওয়া যায়নি।';
            }
        }
        $pkgBookings = PackageBooking::with(['patient.user', 'redemption'])
            ->where('partner_hospital_id', $hospital->id)->whereNull('cancelled_at')->latest()->limit(20)->get();

        $rows = HospitalRedemption::with('patient.user')
            ->where('partner_hospital_id', $hospital->id)
            ->latest()
            ->limit(50)
            ->get();

        $totals = HospitalRedemption::where('partner_hospital_id', $hospital->id)
            ->whereIn('status', ['pending', 'verified'])
            ->selectRaw('status, COUNT(*) c, COALESCE(SUM(bill_amount),0) bill, COALESCE(SUM(discount_amount),0) disc, COALESCE(SUM(commission_amount),0) comm')
            ->groupBy('status')->get()->keyBy('status');
        $unpaid = (float) HospitalRedemption::where('partner_hospital_id', $hospital->id)
            ->where('status', 'verified')->whereNull('received_at')->sum('commission_amount');

        return view('frontend.hospital.dashboard', compact('hospital', 'q', 'card', 'error', 'rows', 'totals', 'unpaid', 'inv', 'invBooking', 'invError', 'pkgBookings'));
    }

    public function redeem(Request $request)
    {
        $hospital = $this->hospital();

        if ($hospital->discount_percent === null) {
            return back()->with('error', 'এই হাসপাতালের ডিসকাউন্ট % এখনো Admin ঠিক করেননি।');
        }

        $data = $request->validate([
            'card_id' => ['required', 'integer'],
            'bill_amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'service' => ['nullable', 'string', 'max:255'],
            'visit_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . now()->subDays(7)->toDateString()],
        ]);

        $card = HealthCard::with('patient.user', 'agent')->find($data['card_id']);
        if (!$card || !$card->isActive() || !$card->patient) {
            return back()->with('error', 'Health Card সচল নয়।');
        }

        $bill = round((float) $data['bill_amount'], 2);

        // Double click / double entry of the same visit.
        $dup = HospitalRedemption::where('partner_hospital_id', $hospital->id)
            ->where('health_card_id', $card->id)
            ->where('bill_amount', $bill)
            ->whereDate('visit_date', $data['visit_date'])
            ->whereIn('status', ['pending', 'verified'])
            ->exists();
        if ($dup) {
            return back()->with('error', 'একই কার্ড, তারিখ ও বিল ইতিমধ্যে এন্ট্রি করা আছে।');
        }

        $agent = $card->agent && $card->agent->status === 'active' ? $card->agent : null;
        $agentRate = $agent ? (float) ($agent->health_card_commission_rate ?? 20) : 0;
        $discountPct = (float) $hospital->discount_percent;
        $commissionPct = (float) ($hospital->commission_percent ?? 0);

        $redemption = HospitalRedemption::create([
            'partner_hospital_id' => $hospital->id,
            'health_card_id' => $card->id,
            'patient_id' => $card->patient_id,
            'agent_id' => $agent?->id,
            'entered_by' => Auth::id(),
            'service' => $data['service'] ?? null,
            'visit_date' => $data['visit_date'],
            'bill_amount' => $bill,
            'discount_percent' => $discountPct,
            'commission_percent' => $commissionPct,
            'agent_rate' => $agentRate,
            'status' => 'pending',
        ] + HospitalRedemption::amounts($bill, $discountPct, $commissionPct, $agentRate));

        return redirect()->route('hospital.dashboard')->with('success',
            'রেকর্ড হয়েছে। রোগী এখন নিজের Health Card পেজে ' . number_format($redemption->patient_pays, 2) . ' টাকা নিশ্চিত করবেন। রোগীর কাছ থেকে এই পরিমাণই নিন।');
    }

    /** Wrong entry: only before the patient has confirmed it. */
    public function cancel(HospitalRedemption $redemption)
    {
        $hospital = $this->hospital();
        abort_unless($redemption->partner_hospital_id === $hospital->id, 403);

        if ($redemption->status !== 'pending') {
            return back()->with('error', 'শুধু অপেক্ষমান (Pending) এন্ট্রি বাতিল করা যায়।');
        }

        $redemption->update(['status' => 'cancelled']);

        return back()->with('success', 'এন্ট্রি বাতিল হয়েছে।');
    }

    /**
     * Amounts for a package bill. The coupon discount is paid out of OUR commission (the hospital
     * collects that much less from the patient), and the agent's share is taken from what is left.
     */
    private function packageAmounts(float $bill, float $discountPct, float $commissionPct, float $agentRate, float $coupon): array
    {
        $a = HospitalRedemption::amounts($bill, $discountPct, $commissionPct, $agentRate);
        $commission = max(0, round((float) $a['commission_amount'] - $coupon, 2));
        $a['commission_amount'] = $commission;
        $a['agent_amount'] = round($commission * $agentRate / 100, 2);

        return $a;
    }

    /**
     * Hospital confirms it is serving this package invoice. This creates the usual bill record
     * (so the patient confirms it and our commission is tracked) and messages the patient.
     */
    public function billPackage(PackageBooking $booking)
    {
        $hospital = $this->hospital();
        abort_unless($booking->partner_hospital_id === $hospital->id, 403);

        if ($booking->cancelled_at) {
            return back()->with('error', 'এই ইনভয়েস বাতিল হয়ে গেছে।');
        }
        if ($booking->stage() !== 'booked') {
            return back()->with('error', 'এই ইনভয়েসের বিল ইতিমধ্যে এন্ট্রি করা আছে।');
        }

        $patient = $booking->patient()->with('user')->first();
        $card = HealthCard::where('patient_id', $patient->id)->where('status', 'approved')->latest('id')->first();
        $card = $card && $card->isActive() ? $card : null;
        // The agent was fixed when the patient booked (link/code first, else the card's agent).
        $agent = $booking->agent_id ? \Modules\Agents\Models\Agent::where('id', $booking->agent_id)->where('status', 'active')->first() : null;
        $agentRate = $agent ? (float) ($agent->package_commission_rate ?? 20) : 0;
        // Commission % set for this hospital inside this package; the hospital's general % is the fallback.
        $link = \App\Models\HealthPackageHospital::where('health_package_id', $booking->health_package_id)->where('partner_hospital_id', $hospital->id)->first();
        $commissionPct = (float) (($link && $link->commission_percent !== null) ? $link->commission_percent : ($hospital->commission_percent ?? 0));

        // Commission is worked out on the package total (before discount); the doctor fee is not part of it.
        $bill = (float) $booking->subtotal;
        $redemption = HospitalRedemption::create([
            'partner_hospital_id' => $hospital->id,
            'health_card_id' => $card?->id,
            'patient_id' => $patient->id,
            'agent_id' => $agent?->id,
            'entered_by' => Auth::id(),
            'service' => 'Package: ' . $booking->package_title . ' (' . $booking->invoice_no . ') + ডাক্তার ফি ' . number_format((float) $booking->doctor_fee, 2),
            'visit_date' => now()->toDateString(),
            'bill_amount' => $bill,
            'discount_percent' => (float) $booking->discount_percent,
            'commission_percent' => $commissionPct,
            'agent_rate' => $agentRate,
            'status' => 'pending',
        ] + $this->packageAmounts($bill, (float) $booking->discount_percent, $commissionPct, $agentRate, (float) $booking->coupon_discount));

        $booking->update(['redemption_id' => $redemption->id]);

        // Message to the patient (email when they have a real one; the booking page always shows it).
        $email = \App\Support\HealthCardNotifier::realEmail(optional($patient->user)->email);
        if ($email) {
            try {
                $total = number_format((float) $booking->total_payable, 2);
                \Illuminate\Support\Facades\Mail::raw(
                    "প্রিয় {$patient->user->name},\n\n{$hospital->name} আপনার প্যাকেজ ইনভয়েস {$booking->invoice_no} ({$booking->package_title}) গ্রহণ করেছে।\n" .
                    "হাসপাতালে পরিশোধযোগ্য মোট: ৳{$total}\n\nপেমেন্টের পর আপনার অ্যাকাউন্টের \"Package Bookings\" পেজ থেকে বিলটি নিশ্চিত করুন:\n" .
                    route('patient.package.booking.show', $booking->id),
                    fn ($m) => $m->to($email)->subject('আপনার হেলথ প্যাকেজ বিল - ' . $booking->invoice_no)
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('hospital.dashboard')->with('success',
            'বিল এন্ট্রি হয়েছে। রোগীকে জানানো হয়েছে। রোগীর কাছ থেকে মোট ৳' . number_format((float) $booking->total_payable, 2) . ' নিন; রোগী নিজের অ্যাকাউন্টে নিশ্চিত করবেন।');
    }
}
