<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\Http\RedirectResponse;

class AuthController extends Controller
{
    // Show Patient Login (Default)
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }
        return view('frontend.login');
    }

    // Handle Login (Email or Mobile Number)
    /** Roles a person can pick on the login page. */
    public const LOGIN_ROLES = ['patient', 'doctor', 'buyer', 'seller', 'agent', 'supplier', 'hospital'];

    public function login(Request $request)
    {
        $loginInput = trim($request->input('login', $request->input('email', '')));
        $password = $request->input('password');

        if (empty($loginInput) || empty($password)) {
            return back()->withErrors([
                'login' => 'Email or Mobile Number and Password are required.',
            ])->withInput();
        }

        $user = null;

        // The same person can have a patient, doctor, agent, buyer, seller and supplier account
        // with the same email/number. The role chosen on the login page picks which one.
        $role = in_array($request->input('role'), self::LOGIN_ROLES, true) ? $request->input('role') : null;

        $candidates = filter_var($loginInput, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $loginInput)->orderBy('id')->get()      // 1. email
            : $this->accountsForPhone($loginInput);                         // 2. mobile number
        if ($role === 'buyer') {
            // Guest purchases are saved on a patient account (password = mobile number),
            // so "Buyer" login accepts buyer accounts first, then that patient account.
            $candidates = $candidates->where('role', 'buyer')
                ->merge($candidates->where('role', 'patient'))
                ->values();
        } elseif ($role) {
            $candidates = $candidates->where('role', $role)->values();
        }

        foreach ($candidates as $candidate) {
            if (Hash::check($password, $candidate->password)) {
                $user = $candidate;
                break;
            }
        }

        // Anyone can study a course, whatever their role. When the login came from a course
        // ("Login to Enroll") and no account of the pre-selected role matched, accept the
        // person's other account with the same email/number and password.
        if (!$user && $role && $this->cameFromCourse($request)) {
            $allAccounts = filter_var($loginInput, FILTER_VALIDATE_EMAIL)
                ? User::where('email', $loginInput)->orderBy('id')->get()
                : $this->accountsForPhone($loginInput);
            $user = $allAccounts->first(fn ($candidate) => $candidate->role !== 'admin' && Hash::check($password, $candidate->password));
        }

        if (!$user && $role) {
            $roleLabel = ucfirst($role);
            return back()->withErrors([
                'login' => "No {$roleLabel} account matches these details. Choose the right role, or check your mobile number/email and password.",
            ])->withInput();
        }

        if ($user) {
            // Block admin accounts from normal/patient login form.
            if ($user->role === 'admin') {
                return redirect()->route('admin.login')->withErrors([
                    'email' => 'Admin account detected. Please use the admin login page.',
                ]);
            }

            // Roles that need admin approval cannot log in until approved.
            if ($blocked = $this->approvalBlockMessage($user)) {
                return back()->withErrors(['login' => $blocked])->withInput();
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            // A doctor who logged in from a scanned Health Card goes back to that card.
            if ($user->role === 'doctor' && ($back = $request->session()->pull('card_scan_return'))
                && str_starts_with($back, url('/card/'))) {
                return redirect()->to($back);
            }

            // A buyer whose purchases live on a patient account lands on its order history.
            if ($role === 'buyer' && $user->role === 'patient') {
                return redirect()->to(route('patient.dashboard') . '#pat_orders');
            }

            // A visitor sent to login from a course page or locked lesson goes back there.
            $intended = $request->session()->get('url.intended');
            if ($this->cameFromCourse($request)) {
                $request->session()->forget('url.intended');
                return redirect()->to($intended);
            }

            // Redirect based on role
            return $this->redirectUser($user);
        }

        return back()->withErrors([
            'login' => 'The email/mobile number or password is incorrect.',
        ])->withInput();
    }

    /**
     * Every user account linked to this mobile number: patient, doctor, buyer, seller, supplier,
     * agent profiles and auto-generated "patient_/guest_<phone>@abcsheba.com" emails.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function accountsForPhone(string $input): \Illuminate\Support\Collection
    {
        $phone = \App\Support\AutoAccount::normalizePhone($input);
        if ($phone === '') {
            return collect();
        }
        $last10 = substr($phone, -10);
        $matchPhone = fn ($q) => $q->where('phone', $phone)->orWhere('phone', 'like', '%' . $last10);

        $userIds = collect();
        foreach ([
            Patient::class,
            Doctor::class,
            \App\Models\BuyerProfile::class,
            \Modules\Ecommerce\Models\SellerProfile::class,
            \App\Models\SupplierProfile::class,
            \Modules\Agents\Models\Agent::class,
            \App\Models\PartnerHospital::class,   // hospital reception login by the hospital's phone
        ] as $model) {
            if (class_exists($model)) {
                $userIds = $userIds->merge($model::where($matchPhone)->whereNotNull('user_id')->pluck('user_id'));
            }
        }

        $userIds = $userIds->merge(
            User::where('email', 'like', 'patient\_%' . $last10 . '%@abcsheba.com')
                ->orWhere('email', 'like', 'guest\_%' . $last10 . '%@abcsheba.com')
                ->pluck('id')
        );

        return User::whereIn('id', $userIds->unique()->values())->orderBy('id')->get();
    }

    // Show Doctor Login
    public function showDoctorLoginForm()
    {
        if (Auth::check() && Auth::user()->role === 'doctor') {
            return $this->redirectDoctorAfterAuth(Auth::user()->doctor);
        }
        return view('frontend.doctor-login');
    }

    // Handle Doctor Login
    public function doctorLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials + ['role' => 'doctor'], $request->boolean('remember'))) {
            $user = Auth::user();

            // Check if the user is a doctor
            if ($user->role !== 'doctor') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors([
                    'email' => 'This account is not registered as a doctor. Please use the patient login instead.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return $this->redirectDoctorAfterAuth($user->doctor);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    // Show Patient Register
    public function showPatientRegisterForm()
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }
        return view('frontend.register');
    }

    // Handle Patient Registration
    public function registerPatient(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            // Email is optional; patients log in with their mobile number
            'email' => ['nullable', 'string', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->where('role', 'patient')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $mobile = \App\Support\AutoAccount::normalizePhone($request->mobile);
        if (strlen($mobile) < 10) {
            return back()->withErrors(['mobile' => 'Enter a valid mobile number (e.g. 01712345678).'])->withInput();
        }

        // This number already has a patient account (e.g. created automatically at booking)
        if (\App\Support\AutoAccount::findPatientByPhone($mobile)) {
            return back()->withErrors([
                'mobile' => 'An account already exists for this mobile number. Sign in with it (accounts created from an appointment or order use password 12345678, or your mobile number), or use Forgot Password.',
            ])->withInput();
        }

        $email = $request->filled('email') ? $request->email : null;
        if (!$email) {
            $email = 'patient_' . $mobile . '@abcsheba.com';
            if (User::where('email', $email)->where('role', 'patient')->exists()) {
                $email = 'patient_' . $mobile . '_' . time() . '@abcsheba.com';
            }
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $email,
            'password' => Hash::make($request->password),
            'role' => 'patient',
        ]);

        // Create Patient Profile
        Patient::create([
            'user_id' => $user->id,
            'phone' => $mobile,
            'address' => '',
        ]);

        Auth::login($user);

        return redirect()->route('patient.dashboard');
    }

    // Show Doctor Register
    public function showDoctorRegisterForm()
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }
        return view('frontend.doctor-register');
    }

    private function redirectAuthenticatedUser(User $user): RedirectResponse
    {
        return $this->redirectUser($user);
    }

    /**
     * Message explaining why this user cannot log in yet, or null if allowed.
     * Doctors are not blocked here: they get the profile/pending page instead.
     */
    private function approvalBlockMessage(User $user): ?string
    {
        switch ($user->role) {
            case 'seller':
                $status = $user->sellerProfile->status ?? null;
                if ($status === 'pending') {
                    return 'Your seller account is pending admin approval.';
                }
                if ($status === 'suspended') {
                    return 'Your seller account has been suspended.';
                }
                return $status ? null : 'Seller profile not found for this account.';
            case 'agent':
                $status = $user->agent->status ?? null;
                if ($status === 'pending') {
                    return 'Your agent account is pending admin approval.';
                }
                if ($status === 'suspended') {
                    return 'Your agent account has been suspended.';
                }
                return $status ? null : 'Agent profile not found for this account.';
            case 'hospital':
                $hospital = \App\Models\PartnerHospital::where('user_id', $user->id)->first();
                return $hospital && $hospital->is_active ? null : 'This hospital account is not active.';
            case 'supplier':
                $status = $user->supplierProfile->status ?? null;
                if ($status === 'pending') {
                    return 'Your supplier account is pending admin approval.';
                }
                if ($status === 'rejected') {
                    return 'Your supplier application was rejected.';
                }
                if ($status === 'suspended') {
                    return 'Your supplier account has been suspended.';
                }
                return $status ? null : 'Supplier profile not found for this account.';
        }

        return null;
    }

    public function redirectUser(User $user): RedirectResponse
    {
        switch ($user->role) {
            case 'doctor':
                return $this->redirectDoctorAfterAuth($user->doctor);
            case 'seller':
                return redirect()->route('ecommerce.seller.dashboard');
            case 'agent':
                return redirect()->route('agent.dashboard');
            case 'supplier':
                return redirect()->route('supplier.dashboard');
            case 'buyer':
                return redirect()->route('buyer.orders');
            case 'hospital':
                return redirect()->route('hospital.dashboard');
            case 'admin':
                return redirect()->route('admin.dashboard');
        }

        return redirect()->route('patient.dashboard');
    }

    // Handle Doctor Registration
    public function registerDoctor(Request $request)
    {
        $cleanMobile = preg_replace('/[^0-9]/', '', (string)$request->mobile);
        if (str_starts_with($cleanMobile, '880')) {
            $cleanMobile = substr($cleanMobile, 3);
        }
        if (!str_starts_with($cleanMobile, '0') && strlen($cleanMobile) === 10) {
            $cleanMobile = '0' . $cleanMobile;
        }
        $request->merge(['mobile' => $cleanMobile]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'regex:/^(01)[3-9][0-9]{8}$/'],
            'email' => ['required', 'string', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->where('role', 'doctor')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms_accept' => ['accepted'],
        ], [
            'mobile.regex' => 'অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'doctor',
        ]);

        // Create Doctor Profile (Pending Status)
        $doctor = Doctor::create([
            'user_id' => $user->id,
            'status' => 'pending',
            'phone' => $cleanMobile,
            // Speciality and Qualification are now nullable
        ]);

        Auth::login($user);

        return $this->redirectDoctorAfterAuth($doctor);
    }

    private function redirectDoctorAfterAuth(?Doctor $doctor): RedirectResponse
    {
        if (!$doctor) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Doctor profile not found.');
        }

        // 1. If profile is not complete, redirect to settings page
        if (!$doctor->isProfileComplete()) {
            return redirect()->route('doctors.profile.settings')
                ->with('warning', 'Please complete your profile to submit for admin approval.');
        }

        // 2. If profile is complete but status is not approved, redirect to settings page with pending notice
        if ($doctor->status !== 'approved') {
            return redirect()->route('doctors.profile.settings')
                ->with('info', 'Your profile is complete and pending admin approval. You will gain access to the dashboard once approved.');
        }

        // 3. Otherwise, go to dashboard
        return redirect()->route('doctors.dashboard');
    }

    public function logout(Request $request)
    {
        // Signed out on the phone: stop sending this user's notifications to that device.
        if ($token = \App\Support\MobileApp::deviceToken($request)) {
            \App\Models\DeviceToken::where('token', $token)->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    /** The login was triggered by a course page (enroll, lesson or course payment). */
    private function cameFromCourse(Request $request): bool
    {
        $intended = $request->session()->get('url.intended');

        return is_string($intended)
            && (str_starts_with($intended, url('/courses/')) || str_starts_with($intended, url('/course-payment/')));
    }
}
