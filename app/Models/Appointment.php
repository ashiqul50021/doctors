<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'appointment_date' => 'date',
        'appointment_time' => 'datetime',
        'reports' => 'array',
    ];

    protected static function booted(): void
    {
        // Online appointments join through our own consultation room (Agora), so the
        // shareable link is always that page — set once the id is known.
        static::created(function (Appointment $appointment) {
            if ($appointment->type === 'online') {
                $appointment->meeting_link = route('appointment.consultation', $appointment->id);
                $appointment->saveQuietly();
            }
        });
    }

    /** Booked through SSLCommerz but the gateway has not confirmed the payment. */
    public function awaitsGatewayPayment(): bool
    {
        return $this->payment_method === 'sslcommerz' && $this->payment_status !== 'paid';
    }

    /** Whether a patient may be called into / join this online consultation. */
    public function isJoinable(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && !$this->awaitsGatewayPayment();
    }

    /** Online-queue appointments still waiting to be seen (excludes unpaid SSLCommerz bookings). */
    public function scopeInOnlineQueue($query)
    {
        return $query->where('type', 'online')
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) {
                $q->where('payment_method', '!=', 'sslcommerz')
                    ->orWhereNull('payment_method')
                    ->orWhere('payment_status', 'paid');
            });
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function agent()
    {
        return $this->belongsTo(\Modules\Agents\Models\Agent::class);
    }
}
