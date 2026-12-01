<?php

namespace App\Support;

use App\Models\BuyerProfile;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Accounts created automatically when a guest books an appointment or places an order.
 * The password is DEFAULT_PASSWORD (12345678); older accounts may still use the mobile number.
 */
class AutoAccount
{
    /** Password given to accounts created automatically at booking / checkout, and by admin reset. */
    public const DEFAULT_PASSWORD = '12345678';

    /** "+880 1712-345678" / "8801712345678" / "01712345678" -> "01712345678" */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }
        return $digits;
    }

    /**
     * Existing patient account whose stored phone matches this number (any common format).
     * Only real patient users count: a doctor/agent who once booked for someone must not "own" that number.
     * When several accounts share the number, the one still using the mobile-number password
     * (the auto-created one) is preferred, then the oldest.
     */
    public static function findPatientByPhone(string $phone): ?Patient
    {
        if ($phone === '') {
            return null;
        }

        return static::patientsByPhone($phone)
            ->sortBy(fn (Patient $p) => [$p->user->password_is_default ? 0 : 1, $p->id])
            ->first();
    }

    /** All patient profiles (with a patient-role user) that use this mobile number. */
    public static function patientsByPhone(string $phone): \Illuminate\Support\Collection
    {
        $phone = static::normalizePhone($phone);
        if ($phone === '') {
            return collect();
        }
        $last10 = substr($phone, -10);

        return Patient::with('user')
            ->where(function ($q) use ($phone, $last10) {
                $q->where('phone', $phone)->orWhere('phone', 'like', '%' . $last10);
            })
            ->whereHas('user', fn ($q) => $q->where('role', 'patient'))
            ->orderBy('id')
            ->get();
    }

    /** Existing buyer account (role buyer) whose buyer profile uses this mobile number. */
    public static function findBuyerByPhone(string $phone): ?User
    {
        $phone = static::normalizePhone($phone);
        if ($phone === '' || !class_exists(BuyerProfile::class)) {
            return null;
        }
        $last10 = substr($phone, -10);

        $profiles = BuyerProfile::with('user')
            ->where(fn ($q) => $q->where('phone', $phone)->orWhere('phone', 'like', '%' . $last10))
            ->whereHas('user', fn ($q) => $q->where('role', 'buyer'))
            ->orderBy('id')
            ->get();

        return $profiles
            ->sortBy(fn (BuyerProfile $b) => [$b->user->password_is_default ? 0 : 1, $b->id])
            ->first()?->user;
    }

    /**
     * The Buyer account an order belongs to: the buyer with this mobile number, else the buyer
     * with this email, else a new buyer account (password 12345678).
     *
     * @return array{0: ?User, 1: bool}  [buyer user (null without a usable phone/email), created now?]
     */
    public static function buyerForOrder(?string $name, ?string $phone, ?string $email, ?string $address = null): array
    {
        $phone = static::normalizePhone($phone);
        $email = trim((string) $email) ?: null;
        if (strlen($phone) < 10) {
            $phone = '';
        }
        if ($phone === '' && !$email) {
            return [null, false];
        }

        $user = $phone !== '' ? static::findBuyerByPhone($phone) : null;
        if (!$user && $email) {
            $user = User::where('email', $email)->where('role', 'buyer')->first();
        }
        if ($user) {
            if (!$user->buyerProfile) {
                BuyerProfile::create(['user_id' => $user->id, 'phone' => $phone ?: null, 'address' => $address]);
            }
            return [$user, false];
        }

        return [static::createBuyerUser((string) $name, $phone, $email, $address), true];
    }

    /**
     * Buyer account created automatically at checkout: password = 12345678,
     * with a buyer profile so it appears in admin > Buyers List.
     */
    public static function createBuyerUser(string $name, string $phone, ?string $email, ?string $address = null): User
    {
        $email = $email ?: null;
        if (!$email || User::where('email', $email)->where('role', 'buyer')->exists()) {
            $email = 'buyer_' . ($phone ?: Str::random(8)) . '@abcsheba.com';
            if (User::where('email', $email)->where('role', 'buyer')->exists()) {
                $email = 'buyer_' . ($phone ?: Str::random(6)) . '_' . time() . '@abcsheba.com';
            }
        }

        $data = [
            'name' => $name ?: 'Guest Buyer',
            'email' => $email,
            'password' => self::DEFAULT_PASSWORD,
            'role' => 'buyer',
        ];
        if (Schema::hasColumn('users', 'password_is_default')) {
            $data['password_is_default'] = true;
        }

        $user = User::create($data);
        BuyerProfile::create(['user_id' => $user->id, 'phone' => $phone, 'address' => $address]);

        return $user;
    }

    /**
     * Create a patient user whose password is 12345678 (DEFAULT_PASSWORD).
     *
     * @return User
     */
    public static function createPatientUser(string $name, string $phone, ?string $email, string $emailPrefix = 'patient'): User
    {
        $email = $email ?: null;
        if (!$email || User::where('email', $email)->where('role', 'patient')->exists()) {
            $email = $emailPrefix . '_' . ($phone ?: Str::random(8)) . '@abcsheba.com';
            if (User::where('email', $email)->where('role', 'patient')->exists()) {
                $email = $emailPrefix . '_' . ($phone ?: Str::random(6)) . '_' . time() . '@abcsheba.com';
            }
        }

        $data = [
            'name' => $name ?: 'Guest Patient',
            'email' => $email,
            'password' => self::DEFAULT_PASSWORD,
            'role' => 'patient',
        ];
        if (Schema::hasColumn('users', 'password_is_default')) {
            $data['password_is_default'] = true;
        }

        return User::create($data);
    }
}
