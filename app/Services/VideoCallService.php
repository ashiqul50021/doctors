<?php

namespace App\Services;

use App\Models\Appointment;
use App\Services\Agora\RtcTokenBuilder;

/**
 * Video consultation via Agora RTC.
 *
 * Every online appointment gets its own Agora channel ("appt-{id}"). Nobody needs an
 * account: the server hands a short-lived token to the doctor/patient after checking
 * they belong to the appointment (see ConsultationController::token).
 */
class VideoCallService
{
    public function isReady(): bool
    {
        return !empty(config('services.agora.app_id')) && !empty(config('services.agora.app_certificate'));
    }

    public function appId(): string
    {
        return (string) config('services.agora.app_id');
    }

    public function channelFor(Appointment $appointment): string
    {
        return 'appt-' . $appointment->id;
    }

    /** The link patients/doctors open to join: our own consultation room page. */
    public function consultationLink(Appointment $appointment): string
    {
        return route('appointment.consultation', $appointment->id);
    }

    /**
     * @return array{token: string, expires_in: int}
     */
    public function tokenFor(string $channel, int $uid): array
    {
        $ttl = max(600, (int) config('services.agora.token_ttl', 7200));

        $token = RtcTokenBuilder::buildTokenWithUid(
            $this->appId(),
            (string) config('services.agora.app_certificate'),
            $channel,
            $uid,
            RtcTokenBuilder::ROLE_PUBLISHER,
            $ttl,
            $ttl
        );

        return ['token' => $token, 'expires_in' => $ttl];
    }
}
