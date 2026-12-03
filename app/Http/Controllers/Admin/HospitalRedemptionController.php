<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HospitalRedemption;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Agents\Models\Agent;
use Modules\Agents\Models\AgentTransaction;

/** Admin: every hospital discount, what each hospital owes us, and the agent share. */
class HospitalRedemptionController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $hospitalId = (int) $request->query('hospital', 0);
        $statuses = ['all', 'pending', 'verified', 'disputed', 'cancelled', 'unpaid'];
        if (!in_array($status, $statuses, true)) {
            $status = 'all';
        }

        $rows = HospitalRedemption::with('hospital', 'patient.user', 'agent.user')
            ->when($hospitalId, fn ($q) => $q->where('partner_hospital_id', $hospitalId))
            ->when($status === 'unpaid', fn ($q) => $q->where('status', 'verified')->whereNull('received_at'))
            ->when(!in_array($status, ['all', 'unpaid'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->limit(300)
            ->get();

        // Per hospital: how much did it give away, how much does it owe us, how much did it pay.
        $summary = HospitalRedemption::selectRaw("partner_hospital_id,
                COUNT(*) as visits,
                SUM(bill_amount) as bill,
                SUM(discount_amount) as discount,
                SUM(commission_amount) as commission,
                SUM(agent_amount) as agent_share,
                SUM(CASE WHEN received_at IS NOT NULL THEN commission_amount ELSE 0 END) as received")
            ->where('status', 'verified')
            ->groupBy('partner_hospital_id')
            ->get()
            ->keyBy('partner_hospital_id');

        $counts = HospitalRedemption::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $unpaidCount = HospitalRedemption::where('status', 'verified')->whereNull('received_at')->count();
        $hospitals = PartnerHospital::orderBy('name')->get();

        return view('admin.hospital-redemptions.index', compact('rows', 'summary', 'counts', 'unpaidCount', 'hospitals', 'status', 'hospitalId'));
    }

    /** The hospital paid us the commission: now (and only now) the agent's share is released. */
    public function received(HospitalRedemption $redemption)
    {
        if ($redemption->status !== 'verified' || $redemption->received_at) {
            return back()->with('error', 'শুধু রোগী-নিশ্চিত এবং এখনো পরিশোধ না হওয়া এন্ট্রিতে এটি করা যায়।');
        }

        DB::transaction(function () use ($redemption) {
            $r = HospitalRedemption::lockForUpdate()->find($redemption->id);
            if ($r->received_at) {
                return;
            }

            $update = ['received_at' => now(), 'received_by' => Auth::id()];

            if ($r->agent_id && (float) $r->agent_amount > 0 && !$r->agent_credited_at) {
                $agent = Agent::lockForUpdate()->find($r->agent_id);
                if ($agent) {
                    $agent->increment('wallet_balance', $r->agent_amount);
                    AgentTransaction::create([
                        'agent_id' => $agent->id,
                        'type' => 'commission_health_card',
                        'amount' => $r->agent_amount,
                        'description' => 'Health Card hospital commission (redemption #' . $r->id . ')',
                        'status' => 'completed',
                        'reference_id' => $r->id,
                    ]);
                    $update['agent_credited_at'] = now();
                }
            }

            $r->update($update);
        });

        return back()->with('success', 'কমিশন প্রাপ্তি লেখা হয়েছে' . ($redemption->agent_id ? ' এবং Agent এর ওয়ালেটে তার অংশ জমা হয়েছে।' : '।'));
    }

    /** Settle a patient's dispute: the bill really was wrong (cancel it) or the patient was mistaken. */
    public function resolve(Request $request, HospitalRedemption $redemption)
    {
        $data = $request->validate(['action' => ['required', 'in:cancel,verify']]);

        if ($redemption->status !== 'disputed') {
            return back()->with('error', 'এই এন্ট্রি আপত্তির অবস্থায় নেই।');
        }

        if ($data['action'] === 'cancel') {
            $redemption->update(['status' => 'cancelled']);
            $msg = 'এন্ট্রি বাতিল করা হয়েছে, কোনো কমিশন ধরা হবে না।';
        } else {
            $redemption->update(['status' => 'verified', 'verified_at' => now()]);
            $msg = 'এন্ট্রি নিশ্চিত (verified) ধরা হয়েছে।';
        }

        return back()->with('success', $msg);
    }
}
