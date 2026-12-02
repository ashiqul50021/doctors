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

        $cards = HealthCard::with('patient.user')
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
}
