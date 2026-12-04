<?php

namespace App\Support;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Validation + saving of the patient's Health Information (patient page and admin edit use the same). */
class HealthInfo
{
    public static function rules(): array
    {
        return [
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
        ];
    }

    /** Validate and save. The mobile number is never part of this: it is changed in Profile Settings only. */
    public static function save(Request $request, Patient $patient): void
    {
        $request->validate(self::rules());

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
    }
}
