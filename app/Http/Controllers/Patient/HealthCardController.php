<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\HealthCard;
use App\Models\HealthCardLog;
use App\Models\Patient;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The patient's own Health Card: request, view/print, new QR, emergency-scan switch, access log. */
class HealthCardController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    private function patient(): Patient
    {
        $user = Auth::user();

        return $user->patient ?: Patient::create(['user_id' => $user->id, 'address' => '']);
    }

    public function show()
    {
        $patient = $this->patient()->load('user', 'healthCard');
        $card = $patient->healthCard;

        $logs = HealthCardLog::with('viewer')
            ->where('patient_id', $patient->id)
            ->latest()
            ->limit(15)
            ->get();

        $hospitals = PartnerHospital::active()->orderBy('name')->get();

        return view('frontend.health-card', compact('patient', 'card', 'logs', 'hospitals'));
    }

    /** Ask the admin for a card (first time, after a rejection, or after expiry). */
    public function requestCard()
    {
        $patient = $this->patient();
        $card = $patient->healthCard;

        if ($card && !$card->canRequest()) {
            return back()->with('error', 'আপনার Health Card এর অনুরোধ আগেই করা হয়েছে।');
        }

        if ($card) {
            $card->update([
                'status' => 'pending',
                'requested_at' => now(),
                'rejected_reason' => null,
                'approved_at' => null,
                'approved_by' => null,
            ]);
        } else {
            HealthCard::create([
                'patient_id' => $patient->id,
                'card_number' => HealthCard::newNumber(),
                'token' => HealthCard::newToken(),
                'status' => 'pending',
                'requested_at' => now(),
            ]);
        }

        return back()->with('success', 'অনুরোধ পাঠানো হয়েছে। Admin অনুমোদন দিলে আপনার Health Card এখানে দেখা যাবে।');
    }

    /** New secret QR link: the old QR / printed card stops working. */
    public function regenerate()
    {
        $card = $this->patient()->healthCard;
        if (!$card || $card->status !== 'approved') {
            return back()->with('error', 'শুধু অনুমোদিত কার্ডের QR বদলানো যায়।');
        }

        $card->update(['token' => HealthCard::newToken()]);

        return back()->with('success', 'নতুন QR তৈরি হয়েছে। পুরনো QR আর কাজ করবে না, নতুন কার্ডটি প্রিন্ট করে নিন।');
    }

    public function toggleEmergency(Request $request)
    {
        $patient = $this->patient();
        $patient->update(['emergency_scan_enabled' => $request->boolean('emergency_scan_enabled')]);

        return back()->with('success', $patient->emergency_scan_enabled
            ? 'Emergency scan চালু হয়েছে।'
            : 'Emergency scan বন্ধ হয়েছে। এখন শুধু লগইন করা ডাক্তার তথ্য দেখতে পারবেন।');
    }
}
