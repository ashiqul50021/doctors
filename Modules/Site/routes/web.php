<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Modules\Site\Http\Controllers\SiteController;

/*
|--------------------------------------------------------------------------
| Core / Site Frontend Routes
|--------------------------------------------------------------------------
*/

// Home
Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Booking routes are handled by Modules/Doctors/routes/web.php

// Chat & Calls
Route::middleware(['auth'])->group(function () {
    Route::get('/chat', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat');
    Route::get('/chat-doctor', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.doctor');
    Route::post('/chat/send', [\App\Http\Controllers\ChatController::class, 'sendMessage'])->name('chat.send');

    // In-App Live Video Consultation Room & Online Waiting Room
    Route::get('/consultation/{appointment_id}', [\App\Http\Controllers\ConsultationController::class, 'room'])->name('appointment.consultation');
    Route::post('/consultation/{appointment_id}/token', [\App\Http\Controllers\ConsultationController::class, 'token'])->name('appointment.consultation.token');
    Route::get('/consultation/{appointment_id}/status',[\App\Http\Controllers\ConsultationController::class, 'checkStatus'])->name('appointment.consultation.status');
    Route::post('/consultation/{appointment_id}/call-next', [\App\Http\Controllers\ConsultationController::class, 'callNextOnline'])->name('appointment.consultation.call_next');
    Route::post('/consultation/{appointment_id}/complete', [\App\Http\Controllers\ConsultationController::class, 'complete'])->name('appointment.consultation.complete');
});
Route::view('/voice-call', 'frontend.voice-call')->name('voice.call');
Route::view('/video-call', 'frontend.video-call')->name('video.call');

// Auth Routes
// One shared login for every role: the old role-specific login URLs now redirect to /login.
Route::redirect('/patient/login', '/login?role=patient')->name('patient.login');
Route::post('/patient/login', [App\Http\Controllers\AuthController::class, 'login'])->name('patient.login.submit');
Route::redirect('/doctor/login', '/login?role=doctor')->name('doctor.login');
Route::post('/doctor/login', [App\Http\Controllers\AuthController::class, 'doctorLogin'])->name('doctor.login.submit');

// Legacy login aliases (keep for compatibility with existing links/middleware)
Route::get('/login', [App\Http\Controllers\AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\AuthController::class, 'login'])->name('login.submit');
// Sign up: one chooser page, then a role-specific form.
Route::get('/register', [App\Http\Controllers\SignupController::class, 'choose'])->name('register');
Route::get('/signup', [App\Http\Controllers\SignupController::class, 'choose'])->name('signup');
Route::get('/signup/patient', [App\Http\Controllers\AuthController::class, 'showPatientRegisterForm'])->name('signup.patient');
Route::get('/signup/{role}', [App\Http\Controllers\SignupController::class, 'showForm'])->whereIn('role', ['buyer', 'seller', 'supplier'])->name('signup.form');
Route::post('/signup/{role}', [App\Http\Controllers\SignupController::class, 'submit'])->whereIn('role', ['buyer', 'seller', 'supplier'])->name('signup.submit');
Route::post('/register', [App\Http\Controllers\AuthController::class, 'registerPatient'])->name('register.submit');
Route::get('/doctor-register', [App\Http\Controllers\AuthController::class, 'showDoctorRegisterForm'])->name('doctor.register');
Route::post('/doctor-register', [App\Http\Controllers\AuthController::class, 'registerDoctor'])->name('doctor.register.submit');
Route::middleware(['auth', 'role:supplier'])->get('/supplier/dashboard', [App\Http\Controllers\Supplier\DashboardController::class, 'index'])->name('supplier.dashboard');
Route::post('/logout', [App\Http\Controllers\AuthController::class, 'logout'])->name('logout');

// Account deletion (Google Play / App Store requirement). The page is public so people can
// find it without the app; sending or cancelling a request needs a signed-in user.
Route::get('/account/delete', [App\Http\Controllers\AccountDeletionController::class, 'show'])->name('account.delete');
Route::middleware('auth')->group(function () {
    Route::post('/account/delete', [App\Http\Controllers\AccountDeletionController::class, 'store'])->name('account.delete.store');
    Route::delete('/account/delete', [App\Http\Controllers\AccountDeletionController::class, 'cancel'])->name('account.delete.cancel');
});
Route::post('/heartbeat', function (Request $request) {
    \Illuminate\Support\Facades\Cache::put('user-online-' . $request->user()->id, true, now()->addMinutes(3));

    return response()->json(['ok' => true]);
})->middleware('auth')->name('heartbeat');
// Password Reset Routes
Route::get('/forgot-password', [App\Http\Controllers\PasswordResetController::class, 'showLinkRequestForm'])->name('forgot.password');
Route::post('/forgot-password', [App\Http\Controllers\PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [App\Http\Controllers\PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.update');

// Google Calendar OAuth
Route::get('/google/callback', [App\Http\Controllers\GoogleAuthController::class, 'callback'])->name('google.callback');
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/google/connect', [App\Http\Controllers\GoogleAuthController::class, 'connect'])->name('google.connect');
    Route::get('/google/status', [App\Http\Controllers\GoogleAuthController::class, 'status'])->name('google.status');
});

// Static Pages
Route::view('/components', 'frontend.components')->name('components');
Route::view('/blank-page', 'frontend.blank-page')->name('blank.page');
Route::view('/privacy-policy', 'frontend.privacy-policy')->name('privacy');
Route::view('/terms-condition', 'frontend.term-condition')->name('terms');

// Maintenance & Utility Routes (local + admin only)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/migrate', function () {
        abort_unless(app()->environment('local'), 404);
        \Illuminate\Support\Facades\Artisan::call('migrate');
        return 'Migration run successfully!';
    });

    Route::get('/migrate-fresh', function () {
        abort_unless(app()->environment('local'), 404);
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh --seed');
        return 'Migration Fresh with Seed run successfully!';
    });

    Route::get('/link', function () {
        abort_unless(app()->environment('local'), 404);
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        return 'Storage linked successfully!';
    });

    Route::get('/optimize-clear', function () {
        abort_unless(app()->environment('local'), 404);
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        return 'Optimization and Cache Cleared!';
    });

    Route::get('/composer-install', function () {
        abort_unless(app()->environment('local'), 404);
        set_time_limit(0);
        $output = shell_exec('cd ' . base_path() . ' && composer install 2>&1');
        return '<pre>' . $output . '</pre>';
    });

    Route::get('/composer-update', function () {
        abort_unless(app()->environment('local'), 404);
        set_time_limit(0);
        $output = shell_exec('cd ' . base_path() . ' && composer update 2>&1');
        return '<pre>' . $output . '</pre>';
    });
});

// API Routes for AJAX
Route::get('/api/areas/{district}', function (App\Models\District $district) {
    return response()->json($district->areas()->orderBy('name')->get());
})->name('api.areas');
Route::get('/health-packages', [App\Http\Controllers\HomeController::class, 'healthPackages'])->name('health-packages');
Route::get('/health-packages/{healthPackage}/book', [App\Http\Controllers\PackageBookingController::class, 'search'])->whereNumber('healthPackage')->name('health-packages.book');
Route::get('/health-packages/{healthPackage}/book/{hospital}', [App\Http\Controllers\PackageBookingController::class, 'form'])->whereNumber(['healthPackage', 'hospital'])->name('health-packages.book.form');
Route::post('/health-packages/{healthPackage}/book/{hospital}', [App\Http\Controllers\PackageBookingController::class, 'store'])->whereNumber(['healthPackage', 'hospital'])->middleware('throttle:10,1')->name('health-packages.book.store');
Route::get('/package-invoice/{token}', [App\Http\Controllers\PackageBookingController::class, 'invoice'])->name('package.invoice');
Route::post('/package-invoice/{token}/cancel', [App\Http\Controllers\PackageBookingController::class, 'cancel'])->middleware('throttle:20,1')->name('package.invoice.cancel');
Route::post('/package-invoice/{token}/confirm', [App\Http\Controllers\PackageBookingController::class, 'confirm'])->middleware('throttle:20,1')->name('package.invoice.confirm');
Route::post('/package-invoice/{token}/dispute', [App\Http\Controllers\PackageBookingController::class, 'dispute'])->middleware('throttle:20,1')->name('package.invoice.dispute');
Route::get('/api/doctors/filter', [App\Http\Controllers\HomeController::class, 'filterDoctors'])->name('api.doctors.filter');

/*
|--------------------------------------------------------------------------
| Patient Routes (Handled by Site Module)
|--------------------------------------------------------------------------
*/

// Patient Pages
// Buyer Pages (shop customers)
Route::middleware(['auth', 'role:buyer'])->prefix('buyer')->name('buyer.')->group(function () {
    Route::get('/orders', [\App\Http\Controllers\Buyer\DashboardController::class, 'orders'])->name('orders');
    Route::get('/change-password', [\App\Http\Controllers\Buyer\DashboardController::class, 'changePassword'])->name('change.password');
    Route::post('/change-password', [\App\Http\Controllers\Buyer\DashboardController::class, 'updatePassword'])->name('change.password.update');
});

// Health Card QR link (public; limited view unless an approved doctor is logged in)
Route::get('/card/{token}', [\App\Http\Controllers\HealthCardScanController::class, 'scan'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:30,1')
    ->name('health-card.scan');

// Partner hospital reception portal
Route::middleware(['auth', 'role:hospital'])->prefix('hospital')->name('hospital.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Hospital\PortalController::class, 'index'])->name('dashboard');
    Route::post('/redeem', [\App\Http\Controllers\Hospital\PortalController::class, 'redeem'])->name('redeem');
    Route::post('/redemptions/{redemption}/cancel', [\App\Http\Controllers\Hospital\PortalController::class, 'cancel'])->name('cancel');
    Route::post('/package-bookings/{booking}/bill', [\App\Http\Controllers\Hospital\PortalController::class, 'billPackage'])->name('package.bill');
});

Route::middleware(['auth', 'role:patient'])->name('patient.')->group(function () {
    Route::get('/health-card', [\App\Http\Controllers\Patient\HealthCardController::class, 'show'])->name('health.card');
    Route::post('/health-card/info', [\App\Http\Controllers\Patient\HealthCardController::class, 'updateHealthInfo'])->name('health.card.info');
    Route::post('/health-card/request', [\App\Http\Controllers\Patient\HealthCardController::class, 'requestCard'])->name('health.card.request');
    Route::post('/health-card/regenerate', [\App\Http\Controllers\Patient\HealthCardController::class, 'regenerate'])->name('health.card.regenerate');
    Route::post('/health-card/redemptions/{redemption}/confirm', [\App\Http\Controllers\Patient\HealthCardController::class, 'confirmRedemption'])->name('health.card.redemption.confirm');
    Route::post('/health-card/redemptions/{redemption}/dispute', [\App\Http\Controllers\Patient\HealthCardController::class, 'disputeRedemption'])->name('health.card.redemption.dispute');
    Route::get('/package-bookings', [\App\Http\Controllers\PackageBookingController::class, 'index'])->name('package.bookings');
    Route::get('/package-bookings/{booking}', [\App\Http\Controllers\PackageBookingController::class, 'show'])->name('package.booking.show');
    Route::get('/patient-dashboard', [\App\Http\Controllers\Patient\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/prescription/{id}', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'show'])->name('prescription.view');
    Route::view('/patient-profile', 'frontend.patient-profile')->name('profile');
    Route::get('/profile-settings', [\App\Http\Controllers\Patient\DashboardController::class, 'profileSettings'])->name('profile.settings');
    Route::post('/profile-settings/photo', [\App\Http\Controllers\Patient\DashboardController::class, 'uploadProfilePhoto'])->name('profile.photo');
    Route::post('/profile-settings', [\App\Http\Controllers\Patient\DashboardController::class, 'updateProfileSettings'])->name('profile.settings.update');
    Route::get('/change-password', [\App\Http\Controllers\Patient\DashboardController::class, 'changePassword'])->name('change.password');
    Route::post('/change-password', [\App\Http\Controllers\Patient\DashboardController::class, 'updatePassword'])->name('change.password.update');
    Route::get('/favourites', [\App\Http\Controllers\Patient\DashboardController::class, 'favourites'])->name('favourites');
    Route::post('/favourite/toggle/{doctor_id}', [\App\Http\Controllers\Patient\DashboardController::class, 'toggleFavourite'])->name('favourite.toggle');
    Route::get('/appointment/{id}/review', [\App\Http\Controllers\Patient\DashboardController::class, 'writeReview'])->name('appointment.review');
    Route::post('/appointment/{id}/review', [\App\Http\Controllers\Patient\DashboardController::class, 'storeReview'])->name('appointment.review.store');
    Route::get('/doctor/{id}/review-redirect', [\App\Http\Controllers\Patient\DashboardController::class, 'reviewRedirect'])->name('doctor.review.redirect');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/invoice-view/{id}', [\App\Http\Controllers\Patient\DashboardController::class, 'viewInvoice'])->name('invoice.view');
});
