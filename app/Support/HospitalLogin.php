<?php

namespace App\Support;

use App\Models\PartnerHospital;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** The reception login (role "hospital") of a partner hospital. One per hospital, whichever form sets it. */
class HospitalLogin
{
    /** @return string|null an error message, or null when fine */
    public static function check(?PartnerHospital $hospital, ?string $email, ?string $password): ?string
    {
        $email = trim((string) $email);
        if ($email === '') {
            return null;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "লগইন ইমেইল ঠিক নয়: {$email}";
        }
        $user = $hospital && $hospital->user_id ? User::find($hospital->user_id) : null;
        $taken = User::where('email', $email)->where('role', 'hospital')->when($user, fn ($q) => $q->where('id', '!=', $user->id))->exists();
        if ($taken) {
            return "এই লগইন ইমেইল অন্য হাসপাতালে ব্যবহার হচ্ছে: {$email}";
        }
        if (!$user && strlen((string) $password) < 8) {
            return "নতুন লগইনের পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের দিন ({$email})";
        }
        if ($password !== null && $password !== '' && strlen($password) < 8) {
            return 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।';
        }

        return null;
    }

    public static function save(PartnerHospital $hospital, ?string $email, ?string $password): void
    {
        $email = trim((string) $email);
        if ($email === '') {
            return;
        }
        $user = $hospital->user_id ? User::find($hospital->user_id) : null;
        if ($user) {
            $user->email = $email;
            $user->name = $hospital->name;
            if ($password) {
                $user->password = Hash::make($password);
            }
            $user->save();
        } else {
            $user = User::create(['name' => $hospital->name, 'email' => $email, 'password' => Hash::make($password), 'role' => 'hospital']);
            $hospital->update(['user_id' => $user->id]);
        }
    }
}
