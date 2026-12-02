<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\HealthCard;
use App\Models\HealthCardLog;
use App\Models\Patient;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * What happens when a Health Card QR is scanned.
 *  - Logged-in, approved doctor : full medical record.
 *  - Anyone else                : card validity + partner-hospital discounts, plus the emergency
 *                                 block (blood group, allergy, anticoagulant, devices, contact)
 *                                 only when the patient has Emergency Scan switched on.
 * Every view is logged so the patient can see who looked.
 */
class HealthCardScanController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    private function approvedDoctor(): bool
    {
        $user = Auth::user();

        return $user && $user->role === 'doctor' && $user->doctor && $user->doctor->status === 'approved';
    }

    private function log(Patient $patient, ?HealthCard $card, string $type, Request $request): void
    {
        HealthCardLog::create([
            'patient_id' => $patient->id,
            'health_card_id' => $card?->id,
            'viewer_user_id' => Auth::id(),
            'viewer_role' => Auth::user()?->role,
            'type' => $type,
            'ip' => $request->ip(),
        ]);
    }

    /** GET /card/{token} - the QR link. */
    public function scan(Request $request, string $token)
    {
        $card = HealthCard::with('patient.user')->where('token', $token)->first();

        // Unknown, pending, rejected, revoked and expired cards all look the same from outside.
        if (!$card || !$card->isActive() || !$card->patient || !$card->patient->user) {
            return response()->view('frontend.health-card-invalid', [], 404);
        }

        $patient = $card->patient;

        if ($this->approvedDoctor()) {
            $this->log($patient, $card, 'doctor_scan', $request);

            return view('frontend.health-card-scan', [
                'mode' => 'full', 'card' => $card, 'patient' => $patient,
                'hospitals' => collect(), 'age' => $this->age($patient),
            ]);
        }

        // After a doctor logs in from this page, bring them back here.
        if (!Auth::check()) {
            session(['card_scan_return' => $request->fullUrl()]);
        }

        $emergency = (bool) $patient->emergency_scan_enabled;
        $this->log($patient, $card, $emergency ? 'emergency' : 'public', $request);

        return view('frontend.health-card-scan', [
            'mode' => $emergency ? 'emergency' : 'verify', 'card' => $card, 'patient' => $patient,
            'hospitals' => PartnerHospital::active()->orderBy('name')->get(), 'age' => null,
        ]);
    }

    /** Doctor: full record of one of their own patients (from "My Patients"). */
    public function doctorPatient(Request $request, Patient $patient)
    {
        $doctor = Auth::user()->doctor;
        abort_unless($doctor && Appointment::where('doctor_id', $doctor->id)->where('patient_id', $patient->id)->exists(), 403);

        $patient->load('user', 'healthCard');
        $this->log($patient, $patient->healthCard, 'doctor_profile', $request);

        return view('frontend.health-card-scan', [
            'mode' => 'full', 'card' => $patient->healthCard, 'patient' => $patient,
            'hospitals' => collect(), 'age' => $this->age($patient), 'fromProfile' => true,
        ]);
    }

    /** Doctor: find a card by its number / pasted link, or scan it with the camera. */
    public function lookup(Request $request)
    {
        $error = null;
        $q = trim((string) $request->query('q', ''));

        if ($q !== '') {
            $card = null;
            if (preg_match('~/card/([A-Za-z0-9]{40})~', $q, $m)) {
                $card = HealthCard::where('token', $m[1])->first();
            } else {
                $card = HealthCard::where('card_number', strtoupper($q))->first();
            }

            if ($card && $card->isActive()) {
                return redirect($card->scanUrl());
            }
            $error = 'এই নম্বরে কোনো সচল Health Card পাওয়া যায়নি।';
        }

        return view('frontend.health-card-lookup', [
            'doctor' => Auth::user()->doctor, 'q' => $q, 'error' => $error,
        ]);
    }

    private function age(Patient $patient): ?int
    {
        return $patient->date_of_birth ? \Carbon\Carbon::parse($patient->date_of_birth)->age : null;
    }
}
