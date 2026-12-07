<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A mobile app install that can receive push notifications for a user. */
class DeviceToken extends Model
{
    protected $guarded = [];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Link a token to a user. A token belongs to one device, so if somebody else signed in on
     * that phone before, the token moves to the new user.
     */
    public static function register(int $userId, string $token, ?string $platform = null, ?string $version = null): self
    {
        return static::updateOrCreate(
            ['token' => $token],
            ['user_id' => $userId, 'platform' => $platform, 'app_version' => $version, 'last_used_at' => now()]
        );
    }
}
