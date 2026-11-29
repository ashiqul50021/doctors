<?php

namespace App\Services\Agora;

/**
 * Agora RTC token builder (AccessToken2, version "007").
 *
 * Port of Agora's official RtcTokenBuilder2 / AccessToken2
 * (github.com/AgoraIO/Tools, DynamicKey/AgoraDynamicKey), limited to the RTC service.
 */
class RtcTokenBuilder
{
    public const ROLE_PUBLISHER = 1;
    public const ROLE_SUBSCRIBER = 2;

    private const VERSION = '007';
    private const SERVICE_RTC = 1;

    private const PRIVILEGE_JOIN_CHANNEL = 1;
    private const PRIVILEGE_PUBLISH_AUDIO = 2;
    private const PRIVILEGE_PUBLISH_VIDEO = 3;
    private const PRIVILEGE_PUBLISH_DATA = 4;

    /**
     * @param int $uid 0 means "any uid"
     * @param int $tokenExpire seconds from now until the token expires
     * @param int $privilegeExpire seconds from now until the join/publish privileges expire
     * @param int|null $issueTs override for tests
     * @param int|null $salt override for tests
     */
    public static function buildTokenWithUid(
        string $appId,
        string $appCertificate,
        string $channelName,
        int $uid,
        int $role,
        int $tokenExpire,
        int $privilegeExpire,
        ?int $issueTs = null,
        ?int $salt = null
    ): string {
        $issueTs ??= time();
        $salt ??= random_int(1, 99999999);

        $privileges = [self::PRIVILEGE_JOIN_CHANNEL => $privilegeExpire];
        if ($role === self::ROLE_PUBLISHER) {
            $privileges[self::PRIVILEGE_PUBLISH_AUDIO] = $privilegeExpire;
            $privileges[self::PRIVILEGE_PUBLISH_VIDEO] = $privilegeExpire;
            $privileges[self::PRIVILEGE_PUBLISH_DATA] = $privilegeExpire;
        }
        ksort($privileges);

        $uidStr = $uid === 0 ? '' : (string) $uid;

        $service = self::uint16(self::SERVICE_RTC)
            . self::mapUint32($privileges)
            . self::string($channelName)
            . self::string($uidStr);

        $signingInfo = self::string($appId)
            . self::uint32($issueTs)
            . self::uint32($tokenExpire)
            . self::uint32($salt)
            . self::uint16(1) // number of services
            . $service;

        $signing = hash_hmac('sha256', $appCertificate, self::uint32($issueTs), true);
        $signing = hash_hmac('sha256', $signing, self::uint32($salt), true);
        $signature = hash_hmac('sha256', $signingInfo, $signing, true);

        return self::VERSION . base64_encode(gzcompress(self::string($signature) . $signingInfo));
    }

    private static function uint16(int $v): string
    {
        return pack('v', $v);
    }

    private static function uint32(int $v): string
    {
        return pack('V', $v);
    }

    private static function string(string $v): string
    {
        return self::uint16(strlen($v)) . $v;
    }

    private static function mapUint32(array $map): string
    {
        $out = self::uint16(count($map));
        foreach ($map as $k => $v) {
            $out .= self::uint16($k) . self::uint32($v);
        }
        return $out;
    }
}
