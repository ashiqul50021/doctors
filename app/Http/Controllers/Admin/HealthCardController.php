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

        $mail = \App\Support\HealthCardNotifier::send($card, 'approved');

        return back()->with('success', 'Health Card অনুমোদিত হয়েছে (' . $card->card_number . ').' . \App\Support\HealthCardNotifier::describe($mail));
    }

    public function reject(Request $request, HealthCard $card)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $card->update(['status' => 'rejected', 'rejected_reason' => $data['reason']]);

        $mail = \App\Support\HealthCardNotifier::send($card, 'rejected');

        return back()->with('success', 'Health Card অনুরোধ বাতিল করা হয়েছে।' . \App\Support\HealthCardNotifier::describe($mail));
    }

    /** Switch off a card that was already approved (QR stops working at once). */
    public function revoke(HealthCard $card)
    {
        $card->update(['status' => 'revoked']);

        $mail = \App\Support\HealthCardNotifier::send($card, 'revoked');

        return back()->with('success', 'Health Card বাতিল করা হয়েছে, QR আর কাজ করবে না।' . \App\Support\HealthCardNotifier::describe($mail));
    }

    /** One card with the patient's full record: check it, correct it, then approve / reject. */
    public function show(HealthCard $card)
    {
        $card->load('patient.user', 'agent.user');
        abort_unless($card->patient && $card->patient->user, 404);

        $logs = \App\Models\HealthCardLog::with('viewer')->where('patient_id', $card->patient_id)->latest()->limit(10)->get();

        return view('admin.health-cards.show', ['card' => $card, 'patient' => $card->patient, 'logs' => $logs]);
    }

    /** Admin corrects the Health Information (never the mobile number) and the edit is logged. */
    public function update(Request $request, HealthCard $card)
    {
        abort_unless($card->patient, 404);

        \App\Support\HealthInfo::save($request, $card->patient);

        \App\Models\HealthCardLog::create([
            'patient_id' => $card->patient_id,
            'health_card_id' => $card->id,
            'viewer_user_id' => Auth::id(),
            'viewer_role' => 'admin',
            'type' => 'admin_edit',
            'ip' => $request->ip(),
        ]);

        return redirect()->route('admin.health-cards.show', $card->id)->with('success', 'Health Information সংশোধন সেভ হয়েছে।');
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
