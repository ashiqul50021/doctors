<?php

namespace App\Support;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Accounts created automatically when a guest books an appointment or places an order.
 * The password is the guest's mobile number (local 11-digit form, e.g. 01712345678).
 */
class AutoAccount
{
    /** "+880 1712-345678" / "8801712345678" / "01712345678" -> "01712345678" */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }
        return $digits;
    }

    /** Existing patient whose stored phone matches this number (any common format). */
    public static function findPatientByPhone(string $phone): ?Patient
    {
        if ($phone === '') {
            return null;
        }
        $last10 = substr($phone, -10);

        return Patient::with('user')
            ->where(function ($q) use ($phone, $last10) {
                $q->where('phone', $phone)->orWhere('phone', 'like', '%' . $last10);
            })
            ->whereNotNull('user_id')
            ->latest('id')
            ->first();
    }

    /**
     * Create a patient user whose password is the mobile number.
     *
     * @return User
     */
    public static function createPatientUser(string $name, string $phone, ?string $email, string $emailPrefix = 'patient'): User
    {
        $email = $email ?: null;
        if (!$email || User::where('email', $email)->exists()) {
            $email = $emailPrefix . '_' . ($phone ?: Str::random(8)) . '@abcsheba.com';
            if (User::where('email', $email)->exists()) {
                $email = $emailPrefix . '_' . ($phone ?: Str::random(6)) . '_' . time() . '@abcsheba.com';
            }
        }

        $data = [
            'name' => $name ?: 'Guest Patient',
            'email' => $email,
            'password' => $phone !== '' ? $phone : Str::random(16),
            'role' => 'patient',
        ];
        if ($phone !== '' && Schema::hasColumn('users', 'password_is_default')) {
            $data['password_is_default'] = true;
        }

        return User::create($data);
    }
}
