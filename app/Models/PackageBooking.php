<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A patient's health-package invoice at one partner hospital. Payment is made at the hospital. */
class PackageBooking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tests' => 'array',
        'doctors' => 'array',
        'cancelled_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'doctor_fee' => 'decimal:2',
        'total_payable' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (PackageBooking $b) {
            $b->token = $b->token ?: \Illuminate\Support\Str::random(40);
        });
    }

    public function url(): string
    {
        return route('package.invoice', $this->token);
    }

    public function hospital()
    {
        return $this->belongsTo(PartnerHospital::class, 'partner_hospital_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function package()
    {
        return $this->belongsTo(HealthPackage::class, 'health_package_id');
    }

    public function redemption()
    {
        return $this->belongsTo(HospitalRedemption::class, 'redemption_id');
    }

    /** booked → billed (hospital entered it) → confirmed / disputed (patient) ; cancelled */
    public function stage(): string
    {
        if ($this->cancelled_at) {
            return 'cancelled';
        }
        $r = $this->redemption;
        if (!$r) {
            return 'booked';
        }

        return ['pending' => 'billed', 'verified' => 'confirmed', 'disputed' => 'disputed', 'cancelled' => 'booked'][$r->status] ?? 'billed';
    }

    public static function newInvoiceNo(): string
    {
        do {
            $no = 'PKG-' . now()->format('ymd') . '-' . random_int(1000, 9999);
        } while (static::where('invoice_no', $no)->exists());

        return $no;
    }
}
