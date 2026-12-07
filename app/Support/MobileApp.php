<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The abcSheba Android/iOS app is a WebView around this site. It identifies itself by adding
 * "abcshebaApp/<version> (<platform>)" to the browser User-Agent, and stores its push
 * notification token in the DEVICE_COOKIE cookie so the site can link it to the signed-in user.
 */
class MobileApp
{
    public const UA_MARKER = 'abcshebaApp/';

    public const DEVICE_COOKIE = 'app_device_token';

    public static function isApp(?Request $request = null): bool
    {
        $request ??= request();

        return str_contains((string) $request->userAgent(), self::UA_MARKER);
    }

    /** 'android', 'ios' or null when the request is not from the app. */
    public static function platform(?Request $request = null): ?string
    {
        $request ??= request();
        if (!self::isApp($request)) {
            return null;
        }

        return preg_match('~abcshebaApp/[^\s]+ \((android|ios)\)~i', (string) $request->userAgent(), $m)
            ? strtolower($m[1])
            : null;
    }

    public static function version(?Request $request = null): ?string
    {
        $request ??= request();

        return preg_match('~abcshebaApp/([0-9][0-9A-Za-z.+-]*)~', (string) $request->userAgent(), $m) ? $m[1] : null;
    }

    /** The push token the app put in its cookie, if it looks like a real FCM token. */
    public static function deviceToken(?Request $request = null): ?string
    {
        $request ??= request();
        $token = $request->cookies->get(self::DEVICE_COOKIE);

        return is_string($token) && preg_match('~^[A-Za-z0-9_:\-]{20,4096}$~', $token) ? $token : null;
    }
}
