<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Patient;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index()
    {
        \App\Support\HealthCardSchema::ensure();
        $patient = Auth::user()->patient;
        if (!$patient) {
            $patient = Patient::create([
                'user_id' => Auth::id(),
                'address' => '',
            ]);
        }
        
        $appointments = Appointment::with(['doctor.user', 'doctor.speciality', 'review'])
            ->where('patient_id', $patient->id)
            ->orderBy('appointment_date', 'desc')
            ->get();
            
        $prescriptions = Prescription::with('doctor.user')
            ->where('patient_id', $patient->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Product orders (shop purchases are saved on the patient account).
        $orders = class_exists(\Modules\Ecommerce\Models\Order::class)
            ? \Modules\Ecommerce\Models\Order::with('items.product')
                ->where('patient_id', $patient->id)
                ->latest()
                ->get()
            : collect();

        return view('frontend.patient-dashboard', compact('appointments', 'prescriptions', 'orders'));
    }

    public function profileSettings()
    {
        \App\Support\HealthCardSchema::ensure();
        $user = Auth::user();
        $patient = $user->patient;
        if (!$patient) {
            $patient = Patient::create([
                'user_id' => $user->id,
                'address' => '',
            ]);
        }

        return view('frontend.profile-settings', compact('user', 'patient'));
    }

    public function updateProfileSettings(Request $request)
    {
        \App\Support\HealthCardSchema::ensure();
        \App\Support\HealthCardSchema::ensureRoleEmailIndex();
        $user = Auth::user();
        $patient = $user->patient;
        if (!$patient) {
            $patient = Patient::create([
                'user_id' => $user->id,
                'address' => '',
            ]);
        }

        $request->merge(['email' => trim((string) $request->email)]);

        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->where('role', $user->role)->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'])],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
            // Medical information (health card)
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

        $fullName = trim($request->first_name . ' ' . ($request->last_name ?? ''));
        $userData = ['name' => $fullName !== '' ? $fullName : $user->name];
        if (strcasecmp($request->email, (string) $user->email) !== 0) {
            $userData['email'] = $request->email; // only touch the email when it really changed
        }
        $user->update($userData);

        $profileImagePath = $patient->profile_image;
        if ($request->hasFile('profile_image')) {
            if ($patient->profile_image) {
                ImageService::delete($patient->profile_image);
            }
            $profileImagePath = ImageService::upload($request->file('profile_image'), 'patients', 80, 400);
        }

        $patient->update([
            'phone' => $request->phone,
            'date_of_birth' => $request->date_of_birth,
            'blood_group' => $request->blood_group,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'zip_code' => $request->zip_code,
            'country' => $request->country,
            'profile_image' => $profileImagePath,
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

        return redirect()->back()->with('success', 'Profile updated successfully!');
    }

    public function changePassword()
    {
        return view('frontend.change-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->back()->with('success', 'Password updated successfully!');
    }

    public function favourites()
    {
        $patient = Auth::user()->patient;
        if (!$patient) {
            $patient = Patient::create([
                'user_id' => Auth::id(),
                'address' => '',
            ]);
        }
        
        $doctors = $patient->favouriteDoctors()->with(['user', 'speciality', 'district'])->get();
        return view('frontend.favourites', compact('doctors'));
    }

    public function toggleFavourite($doctorId)
    {
        $doctor = \App\Models\Doctor::find($doctorId);
        if (!$doctor) {
            return response()->json([
                'status' => 'error',
                'message' => 'Doctor not found.'
            ], 404);
        }

        $patient = Auth::user()->patient;
        if (!$patient) {
            $patient = Patient::create([
                'user_id' => Auth::id(),
                'address' => '',
            ]);
        }

        $result = $patient->favouriteDoctors()->toggle($doctorId);
        $status = count($result['attached']) > 0 ? 'added' : 'removed';

        return response()->json([
            'status' => 'success',
            'action' => $status,
            'message' => $status === 'added' 
                ? 'Doctor added to favourites successfully.' 
                : 'Doctor removed from favourites successfully.'
        ]);
    }

    public function viewInvoice($id)
    {
        $appointment = Appointment::with(['doctor.user', 'patient.user', 'doctor.speciality'])->findOrFail($id);

        $user = Auth::user();
        if ($user->role === 'patient') {
            if (!$appointment->patient || $appointment->patient->user_id !== $user->id) {
                abort(403, 'Unauthorized action.');
            }
        } elseif ($user->role === 'doctor') {
            if (!$appointment->doctor || $appointment->doctor->user_id !== $user->id) {
                abort(403, 'Unauthorized action.');
            }
        } else {
            abort(403, 'Unauthorized action.');
        }

        $siteSettings = \App\Models\SiteSetting::pluck('value', 'key')->toArray();

        return view('frontend.invoice-view', compact('appointment', 'siteSettings'));
    }

    public function writeReview($appointmentId)
    {
        $patient = Auth::user()->patient;
        if (!$patient) {
            abort(404, 'Patient profile not found.');
        }

        $appointment = Appointment::with(['doctor.user', 'review'])
            ->where('patient_id', $patient->id)
            ->findOrFail($appointmentId);

        if ($appointment->status !== 'completed') {
            return back()->with('error', 'You can only review completed appointments.');
        }

        if ($appointment->review) {
            return back()->with('error', 'You have already reviewed this appointment.');
        }

        return view('frontend.write-review', compact('appointment'));
    }

    public function storeReview(Request $request, $appointmentId)
    {
        $patient = Auth::user()->patient;
        if (!$patient) {
            abort(404, 'Patient profile not found.');
        }

        $appointment = Appointment::with('review')
            ->where('patient_id', $patient->id)
            ->findOrFail($appointmentId);

        if ($appointment->status !== 'completed') {
            return back()->with('error', 'You can only review completed appointments.');
        }

        if ($appointment->review) {
            return back()->with('error', 'You have already reviewed this appointment.');
        }

        $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        \App\Models\Review::create([
            'doctor_id' => $appointment->doctor_id,
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'is_approved' => true,
        ]);

        return redirect()->route('patient.dashboard')
            ->with('success', 'Review submitted successfully!');
    }

    public function reviewRedirect($doctorId)
    {
        $patient = Auth::user()->patient;
        if (!$patient) {
            return redirect()->route('login')->with('warning', 'Please log in as a patient to write a review.');
        }

        $appointment = Appointment::where('patient_id', $patient->id)
            ->where('doctor_id', $doctorId)
            ->where('status', 'completed')
            ->whereDoesntHave('review')
            ->orderBy('appointment_date', 'desc')
            ->first();

        if (!$appointment) {
            return redirect()->route('doctors.profile', $doctorId)
                ->with('warning', 'You can only review this doctor after completing an appointment with them.');
        }

        return redirect()->route('patient.appointment.review', $appointment->id);
    }
}
