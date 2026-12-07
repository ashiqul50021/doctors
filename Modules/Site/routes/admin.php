<?php

use Illuminate\Support\Facades\Route;
use Modules\Site\Http\Controllers\SiteController;

/*
|--------------------------------------------------------------------------
| Site Admin Routes
|--------------------------------------------------------------------------
*/

// Admin Auth Routes (Guest)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
});

// Admin Protected Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/account-deletion-requests', [App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'index'])->name('account-deletion-requests.index');
    Route::patch('/account-deletion-requests/{deletionRequest}', [App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'update'])->name('account-deletion-requests.update');
    Route::get('/', [App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');

    // Admin Schedule Management
    Route::get('/doctors/{doctor}/schedule', [App\Http\Controllers\Admin\DoctorScheduleController::class, 'edit'])->name('doctors.schedule');
    Route::post('/doctors/{doctor}/schedule', [App\Http\Controllers\Admin\DoctorScheduleController::class, 'update'])->name('doctors.schedule.update');
    Route::delete('/doctors/schedule/{id}', [App\Http\Controllers\Admin\DoctorScheduleController::class, 'destroy'])->name('doctors.schedule.destroy');

    // Supplier & Buyer Management
    Route::get('/suppliers', [App\Http\Controllers\Admin\SupplierController::class, 'index'])->name('suppliers.index');
    Route::patch('/suppliers/{id}/status', [App\Http\Controllers\Admin\SupplierController::class, 'updateStatus'])->name('suppliers.update-status');
    Route::get('/buyers', [App\Http\Controllers\Admin\SupplierController::class, 'buyers'])->name('buyers.index');

    // Order Management
    Route::get('/orders', [App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{id}/status', [App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('orders.status');

    // Coupon Management
    Route::resource('coupons', App\Http\Controllers\Admin\CouponController::class);

    // Health Packages Management
    Route::resource('health-packages', App\Http\Controllers\Admin\HealthPackageController::class);

    // Doctor Approval & Rejection
    Route::post('/doctors/{id}/approve', [App\Http\Controllers\AdminController::class, 'approveDoctor'])->name('doctors.approve');
    Route::post('/doctors/{id}/reject', [App\Http\Controllers\AdminController::class, 'rejectDoctor'])->name('doctors.reject');

    Route::get('/patients', [App\Http\Controllers\AdminController::class, 'patients'])->name('patients');
    Route::delete('/patients/{patient}', [App\Http\Controllers\AdminController::class, 'destroyPatient'])->name('patients.destroy');

    // Health Cards & partner hospitals (discounts)
    Route::get('/health-cards', [App\Http\Controllers\Admin\HealthCardController::class, 'index'])->name('health-cards.index');
    Route::get('/health-cards/{card}', [App\Http\Controllers\Admin\HealthCardController::class, 'show'])->whereNumber('card')->name('health-cards.show');
    Route::post('/health-cards/{card}/update', [App\Http\Controllers\Admin\HealthCardController::class, 'update'])->name('health-cards.update');
    Route::post('/health-cards/{card}/approve', [App\Http\Controllers\Admin\HealthCardController::class, 'approve'])->name('health-cards.approve');
    Route::post('/health-cards/{card}/reject', [App\Http\Controllers\Admin\HealthCardController::class, 'reject'])->name('health-cards.reject');
    Route::post('/health-cards/{card}/revoke', [App\Http\Controllers\Admin\HealthCardController::class, 'revoke'])->name('health-cards.revoke');
    Route::post('/health-cards/{card}/agent', [App\Http\Controllers\Admin\HealthCardController::class, 'setAgent'])->name('health-cards.agent');
    Route::get('/hospital-redemptions', [App\Http\Controllers\Admin\HospitalRedemptionController::class, 'index'])->name('hospital-redemptions.index');
    Route::post('/hospital-redemptions/{redemption}/received', [App\Http\Controllers\Admin\HospitalRedemptionController::class, 'received'])->name('hospital-redemptions.received');
    Route::post('/hospital-redemptions/{redemption}/resolve', [App\Http\Controllers\Admin\HospitalRedemptionController::class, 'resolve'])->name('hospital-redemptions.resolve');
    Route::resource('partner-hospitals', App\Http\Controllers\Admin\PartnerHospitalController::class)->except(['show', 'create']);
    Route::post('/users/{user}/reset-password-to-phone', [App\Http\Controllers\AdminController::class, 'resetPasswordToPhone'])->name('users.reset-password-to-phone');
    Route::get('/appointments', [App\Http\Controllers\AdminController::class, 'appointments'])->name('appointments');
    Route::get('/reviews', [App\Http\Controllers\AdminController::class, 'reviews'])->name('reviews');
    Route::get('/transactions', [App\Http\Controllers\AdminController::class, 'transactions'])->name('transactions');
    Route::get('/invoice-report', [App\Http\Controllers\AdminController::class, 'reports'])->name('invoice.report');

    // Site Settings
    Route::get('/site-settings', [App\Http\Controllers\Admin\SiteSettingController::class, 'index'])->name('site-settings.index');
    Route::put('/site-settings', [App\Http\Controllers\Admin\SiteSettingController::class, 'update'])->name('site-settings.update');
    Route::put('/site-settings/banner', [App\Http\Controllers\Admin\SiteSettingController::class, 'updateBanner'])->name('site-settings.update-banner');

    // Banners
    Route::resource('banners', App\Http\Controllers\Admin\BannerController::class);

    // Banner Settings
    Route::get('/banner-settings', [App\Http\Controllers\Admin\SiteSettingController::class, 'bannerIndex'])->name('banner-settings.index');
    Route::put('/banner-settings', [App\Http\Controllers\Admin\SiteSettingController::class, 'updateBanner'])->name('banner-settings.update');

    // Menu Manager
    Route::get('menus/{menu}/delete', [App\Http\Controllers\Admin\MenuController::class, 'delete'])->name('menus.delete');
    Route::resource('menus', App\Http\Controllers\Admin\MenuController::class);

    // Profile
    Route::get('/profile', [App\Http\Controllers\AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [App\Http\Controllers\AdminController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [App\Http\Controllers\AdminController::class, 'updatePassword'])->name('profile.password.update');
});
