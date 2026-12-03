<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Admin: approve / reject / revoke patients' Health Card requests. */
class HealthCardController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $statuses = ['pending', 'approved', 'rejected', 'revoked', 'all'];
        if (!in_array($status, $statuses, true)) {
            $status = 'pending';
        }

        $cards = HealthCard::with('patient.user', 'agent.user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('requested_at')
            ->get();

        $counts = HealthCard::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.health-cards.index', compact('cards', 'status', 'counts'));
    }

    public function approve(HealthCard $card)
    {
        $card->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => Auth::id(),
            'expires_at' => now()->addYears(HealthCard::VALIDITY_YEARS)->toDateString(),
            'rejected_reason' => null,
        ]);

        return back()->with('success', 'Health Card অনুমোদিত হয়েছে (' . $card->card_number . ').');
    }

    public function reject(Request $request, HealthCard $card)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $card->update(['status' => 'rejected', 'rejected_reason' => $data['reason']]);

        return back()->with('success', 'Health Card অনুরোধ বাতিল করা হয়েছে।');
    }

    /** Switch off a card that was already approved (QR stops working at once). */
    public function revoke(HealthCard $card)
    {
        $card->update(['status' => 'revoked']);

        return back()->with('success', 'Health Card বাতিল করা হয়েছে, QR আর কাজ করবে না।');
    }

    /** Link (or unlink, with an empty code) the agent who referred this card holder. */
    public function setAgent(Request $request, HealthCard $card)
    {
        $code = trim((string) $request->input('referral_code', ''));
        if ($code === '') {
            $card->update(['agent_id' => null]);

            return back()->with('success', 'Agent সরানো হয়েছে।');
        }

        $agent = \Modules\Agents\Models\Agent::where('referral_code', $code)->first();
        if (!$agent) {
            return back()->with('error', 'এই রেফারেল কোডের কোনো Agent নেই।');
        }
        $card->update(['agent_id' => $agent->id]);

        return back()->with('success', 'Agent যুক্ত হয়েছে: ' . optional($agent->user)->name);
    }
}
