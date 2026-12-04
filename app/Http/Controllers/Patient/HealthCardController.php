<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\HealthCard;
use App\Models\HealthCardLog;
use App\Models\HospitalRedemption;
use App\Models\Patient;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** The patient's own Health Card: request, view/print, new QR, access log. */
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

        $redemptions = HospitalRedemption::with('hospital')
            ->where('patient_id', $patient->id)
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->limit(30)
            ->get();

        return view('frontend.health-card', compact('patient', 'card', 'logs', 'hospitals', 'redemptions'));
    }

    /** Date of birth, blood group and the medical details printed on / shown by the card. */
    public function updateHealthInfo(Request $request)
    {
        $patient = $this->patient();

        $request->validate([
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'])],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'chronic_diseases' => ['nullable', 'array'],
            'chronic_diseases.*' => ['string', Rule::in(array_keys(Patient::CHRONIC_DISEASES))],
            'chronic_diseases_other' => ['nullable', 'string', 'max:1000'],
            'current_medications' => ['nullable', 'string', 'max:3000'],
            'implanted_devices' => ['nullable', 'array'],
            'implanted_devices.*' => ['string', Rule::in(array_keys(Patient::IMPLANTED_DEVICES))],
            'implanted_devices_other' => ['nullable', 'string', 'max:1000'],
            'past_surgeries' => ['nullable', 'string', 'max:2000'],
            'anticoagulant_details' => ['nullable', 'string', 'max:500'],
            'vaccinations' => ['nullable', 'string', 'max:2000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $patient->update([
            'date_of_birth' => $request->date_of_birth ?: null,
            'blood_group' => $request->blood_group ?: null,
            'allergies' => $request->allergies,
            'chronic_diseases' => array_values($request->input('chronic_diseases', [])),
            'chronic_diseases_other' => $request->chronic_diseases_other,
            'current_medications' => $request->current_medications,
            'implanted_devices' => array_values($request->input('implanted_devices', [])),
            'implanted_devices_other' => $request->implanted_devices_other,
            'past_surgeries' => $request->past_surgeries,
            'anticoagulant_use' => $request->boolean('anticoagulant_use'),
            'anticoagulant_details' => $request->boolean('anticoagulant_use') ? $request->anticoagulant_details : null,
            'vaccinations' => $request->vaccinations,
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_relation' => $request->emergency_contact_relation,
            'emergency_contact_phone' => $request->emergency_contact_phone,
        ]);

        return redirect()->to(route('patient.health.card') . '#health-info')->with('success', 'Health Information সেভ হয়েছে।');
    }

    /** Ask the admin for a card (first time, after a rejection, or after expiry). */
    public function requestCard(Request $request)
    {
        $patient = $this->patient();
        $card = $patient->healthCard;

        // Optional: the agent who told this person about the card.
        $agentId = null;
        $code = trim((string) $request->input('referral_code', ''));
        if ($code !== '') {
            $agent = \Modules\Agents\Models\Agent::active()->where('referral_code', $code)->first();
            if (!$agent) {
                return back()->with('error', 'এই Agent রেফারেল কোডটি পাওয়া যায়নি। কোডটি ঠিক করুন অথবা ফাঁকা রাখুন।')->withInput();
            }
            $agentId = $agent->id;
        }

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
            ] + ($agentId ? ['agent_id' => $agentId] : []));
        } else {
            HealthCard::create([
                'patient_id' => $patient->id,
                'card_number' => HealthCard::newNumber(),
                'token' => HealthCard::newToken(),
                'status' => 'pending',
                'requested_at' => now(),
                'agent_id' => $agentId,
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

    /** The patient checks the bill the hospital entered. Only a confirmed bill earns commission. */
    public function confirmRedemption(HospitalRedemption $redemption)
    {
        $patient = $this->patient();
        abort_unless($redemption->patient_id === $patient->id, 403);

        if ($redemption->status !== 'pending') {
            return back()->with('error', 'এই এন্ট্রিটি আর নিশ্চিত করার অপেক্ষায় নেই।');
        }

        $redemption->update(['status' => 'verified', 'verified_at' => now(), 'dispute_reason' => null]);

        return back()->with('success', 'ধন্যবাদ, বিলটি নিশ্চিত হয়েছে।');
    }

    /** The patient says the amount is wrong (e.g. the hospital asked for more than shown). */
    public function disputeRedemption(Request $request, HospitalRedemption $redemption)
    {
        $patient = $this->patient();
        abort_unless($redemption->patient_id === $patient->id, 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        if (!in_array($redemption->status, ['pending', 'verified'], true) || $redemption->received_at) {
            return back()->with('error', 'এই এন্ট্রিতে এখন আর আপত্তি জানানো যাবে না।');
        }

        $redemption->update(['status' => 'disputed', 'dispute_reason' => $data['reason']]);

        return back()->with('success', 'আপনার আপত্তি Admin এর কাছে পৌঁছেছে। আমরা যাচাই করে জানাব।');
    }
}
