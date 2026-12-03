<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class HealthCard extends Model
{
    protected $guarded = [];

    protected $casts = [
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'expires_at' => 'date',
    ];

    /** Years a card stays valid after admin approval. */
    public const VALIDITY_YEARS = 2;

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function agent()
    {
        return $this->belongsTo(\Modules\Agents\Models\Agent::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'approved' && (!$this->expires_at || !$this->expires_at->isPast());
    }

    public function isExpired(): bool
    {
        return $this->status === 'approved' && $this->expires_at && $this->expires_at->isPast();
    }

    /** The patient may (re)request after a rejection or when the card has expired. */
    public function canRequest(): bool
    {
        return $this->status === 'rejected' || $this->isExpired();
    }

    public function scanUrl(): string
    {
        return url('/card/' . $this->token);
    }

    public static function newToken(): string
    {
        do {
            $token = Str::random(40);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    public static function newNumber(): string
    {
        do {
            $number = 'ABC-' . random_int(1000, 9999) . '-' . random_int(1000, 9999);
        } while (static::where('card_number', $number)->exists());

        return $number;
    }
}
