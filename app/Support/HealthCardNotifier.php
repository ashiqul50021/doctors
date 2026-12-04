<?php

namespace App\Support;

use App\Mail\HealthCardStatusMail;
use App\Models\HealthCard;
use Illuminate\Support\Facades\Mail;

/**
 * Email the card holder when their card is approved / rejected / revoked.
 * Never throws: a mail problem must not stop the admin's approval.
 */
class HealthCardNotifier
{
    /** Accounts made automatically from a phone number have a made-up address on our own domain. */
    public static function realEmail(?string $email): ?string
    {
        $email = trim((string) $email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($email), '@abcsheba.com')) {
            return null;
        }

        return $email;
    }

    /** @return string 'sent' | 'no_email' | 'failed' */
    public static function send(HealthCard $card, string $event): string
    {
        $card->loadMissing('patient.user');
        $user = optional($card->patient)->user;
        $email = self::realEmail(optional($user)->email);

        if (!$email) {
            return 'no_email';
        }

        try {
            Mail::to($email)->send(new HealthCardStatusMail($card, $event, $user->name));

            return 'sent';
        } catch (\Throwable $e) {
            report($e);

            return 'failed';
        }
    }

    public static function describe(string $result): string
    {
        return [
            'sent' => ' রোগীর ইমেইলে জানানো হয়েছে।',
            'no_email' => ' রোগীর কোনো আসল ইমেইল নেই, তাই ইমেইল পাঠানো হয়নি।',
            'failed' => ' ইমেইল পাঠানো যায়নি (মেইল সেটিং যাচাই করুন)।',
        ][$result] ?? '';
    }
}
