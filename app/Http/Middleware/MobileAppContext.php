<?php

namespace App\Http\Middleware;

use App\Models\DeviceToken;
use App\Support\MobileApp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request. For requests from the abcSheba mobile app it:
 *  - tells the views (`$inApp`) so they can hide website-only parts;
 *  - keeps the user signed in: the site session lasts only a couple of hours, so an app user
 *    gets a "remember me" login and is not sent back to the login page every time;
 *  - links the app's push notification token to the signed-in user.
 */
class MobileAppContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $inApp = MobileApp::isApp($request);
        View::share('inApp', $inApp);

        if ($inApp && $request->hasSession() && Auth::guard('web')->check()) {
            $guard = Auth::guard('web');
            $user = $guard->user();

            if (!$request->cookies->has($guard->getRecallerName())) {
                $guard->login($user, true);
            }

            $token = MobileApp::deviceToken($request);
            if ($token && $request->session()->get('app_device_token_synced') !== $user->id . '|' . $token) {
                DeviceToken::register($user->id, $token, MobileApp::platform($request), MobileApp::version($request));
                $request->session()->put('app_device_token_synced', $user->id . '|' . $token);
            }
        }

        return $next($request);
    }
}
