<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\UpdateLastSeen::class,
            \Modules\Agents\Http\Middleware\ReferralTracker::class,
            \App\Http\Middleware\MobileAppContext::class,
        ]);

        // The mobile app writes its push token into this cookie itself, so it is not encrypted.
        $middleware->encryptCookies(except: [\App\Support\MobileApp::DEVICE_COOKIE]);

        $middleware->validateCsrfTokens(except: [
            'sslcommerz/success',
            'sslcommerz/cancel',
            'sslcommerz/fail',
            'sslcommerz/ipn',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'doctor.profile.completed' => \App\Http\Middleware\EnsureDoctorProfileCompleted::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            if ($request->is('doctor') || $request->is('doctor/*')) {
                return route('doctor.login');
            }

            if ($request->is('agent') || $request->is('agent/*')) {
                return route('agent.login');
            }

            return route('patient.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // "419 Page Expired" (old form / session replaced by a login in another tab):
        // go back to the form with what was typed (never the password) instead of a dead end.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect()->back(fallback: url('/'))
                ->withInput($request->except(['password', 'password_confirmation', 'login_password', '_token']))
                ->with('error', 'পেজের মেয়াদ শেষ হয়ে গিয়েছিল (অন্য ট্যাবে লগইন/লগআউট করলেও এটা হয়)। অনুগ্রহ করে আবার চেষ্টা করুন।');
        });
    })->create();
