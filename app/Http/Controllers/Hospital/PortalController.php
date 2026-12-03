<?php

namespace App\Http\Controllers\Hospital;

use App\Http\Controllers\Controller;
use App\Models\HealthCard;
use App\Models\HospitalRedemption;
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

        return view('frontend.hospital.dashboard', compact('hospital', 'q', 'card', 'error', 'rows', 'totals', 'unpaid'));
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
}
