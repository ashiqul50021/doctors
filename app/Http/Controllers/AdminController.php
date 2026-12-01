<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        $doctorCount = Doctor::count();
        $patientCount = Patient::count();
        $appointmentCount = Appointment::count();

        // Recent doctors or appointments could be added here
        $recentDoctors = Doctor::with('user', 'speciality')->orderBy('created_at', 'desc')->take(5)->get();

        return view('admin.dashboard', compact('doctorCount', 'patientCount', 'appointmentCount', 'recentDoctors'));
    }

    public function doctors()
    {
        $doctors = Doctor::with('user', 'speciality')->latest()->get();
        return view('admin.doctor-list', compact('doctors'));
    }

    public function approveDoctor($id)
    {
        $doctor = Doctor::findOrFail($id);
        $doctor->update([
            'status' => 'approved',
            'is_verified' => true,
        ]);

        return back()->with('success', 'Doctor approved successfully.');
    }

    public function rejectDoctor($id)
    {
        $doctor = Doctor::findOrFail($id);
        $doctor->update([
            'status' => 'rejected',
        ]);

        return back()->with('success', 'Doctor rejected successfully.');
    }

    public function patients()
    {
        $patients = Patient::with(['user', 'appointments'])->latest()->get();
        return view('admin.patient-list', compact('patients'));
    }

    /**
     * Delete a patient: the patient profile and its login account (role patient only),
     * with their appointments, prescriptions, favourites and reviews.
     * Shop orders are kept for sales records (customer name/phone stay on the order).
     */
    public function destroyPatient(Patient $patient)
    {
        $name = $patient->user->name ?? ('#PT' . $patient->id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($patient) {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) {
                \Illuminate\Support\Facades\DB::table('orders')->where('patient_id', $patient->id)->update(['patient_id' => null]);
            }

            $user = $patient->user;
            $patient->delete();

            // Only the patient login is removed; the same person's doctor/buyer/... accounts stay.
            if ($user && $user->role === 'patient') {
                $user->delete();
            }
        });

        return redirect()->route('admin.patients')->with('success', "Patient {$name} deleted.");
    }

    /**
     * Forgotten password: set it back to the user's mobile number (patient or buyer profile).
     * Passwords are stored hashed and cannot be shown; after this reset the admin can tell the
     * user "your password is your mobile number".
     */
    public function resetPasswordToPhone(\App\Models\User $user)
    {
        if (!in_array($user->role, ['patient', 'buyer'], true)) {
            return back()->with('error', 'Only patient and buyer passwords can be reset here.');
        }

        $phone = \App\Support\AutoAccount::normalizePhone(
            optional($user->patient)->phone ?: optional($user->buyerProfile)->phone
        );
        if (strlen($phone) < 10) {
            return back()->with('error', 'No valid mobile number on this account, so the password was not changed.');
        }

        $user->password = $phone;
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'password_is_default')) {
            $user->password_is_default = true;
        }
        $user->save();

        return back()->with('success', "{$user->name}: password is now the mobile number {$phone}.");
    }

    public function appointments()
    {
        $appointments = Appointment::with(['doctor.user', 'doctor.speciality', 'patient.user'])->latest()->get();
        return view('admin.appointment-list', compact('appointments'));
    }

    public function reviews()
    {
        $reviews = \App\Models\Review::with(['doctor.user', 'patient.user'])->latest()->get();
        return view('admin.reviews', compact('reviews'));
    }

    public function transactions()
    {
        // Assuming Order or Transaction model exists
        if (class_exists('App\Models\Transaction')) {
            $transactions = \App\Models\Transaction::with('patient.user')->latest()->get();
        } else {
            $transactions = []; // Fallback
        }
        return view('admin.transactions-list', compact('transactions'));
    }

    public function reports()
    {
        // Placeholder for reports
        return view('admin.invoice-report');
    }

    public function profile()
    {
        $admin = Auth::user();
        return view('admin.profile', compact('admin'));
    }

    public function updateProfile(Request $request)
    {
        $admin = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
        ]);

        $admin->update($data);

        return redirect()->route('admin.profile')->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $admin = Auth::user();

        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($request->current_password, $admin->password)) {
            return back()->withErrors([
                'current_password' => 'Current password is incorrect.',
            ]);
        }

        $admin->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.profile')->with('success', 'Password updated successfully.');
    }
}
