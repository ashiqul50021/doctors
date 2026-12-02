<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'chronic_diseases' => 'array',
        'implanted_devices' => 'array',
        'anticoagulant_use' => 'boolean',
        'emergency_scan_enabled' => 'boolean',
    ];

    public const CHRONIC_DISEASES = [
        'diabetes' => 'Diabetes (ডায়াবেটিস)',
        'hypertension' => 'Hypertension (উচ্চ রক্তচাপ)',
        'ihd' => 'IHD (হৃদরোগ)',
        'asthma' => 'Asthma (হাঁপানি)',
        'epilepsy' => 'Epilepsy (মৃগী)',
    ];

    public const IMPLANTED_DEVICES = [
        'pacemaker' => 'Pacemaker',
        'icd' => 'ICD',
        'stent' => 'Stent (স্টেন্টিং)',
        'prosthetic_valve' => 'Prosthetic valve',
    ];

    public function healthCard()
    {
        return $this->hasOne(HealthCard::class);
    }

    /** Selected chronic diseases (labels) plus the free-text "other" points. */
    public function chronicDiseaseLabels(): array
    {
        $labels = collect($this->chronic_diseases ?? [])
            ->map(fn ($k) => self::CHRONIC_DISEASES[$k] ?? null)->filter()->values()->all();
        return array_merge($labels, self::lines($this->chronic_diseases_other));
    }

    public function implantedDeviceLabels(): array
    {
        $labels = collect($this->implanted_devices ?? [])
            ->map(fn ($k) => self::IMPLANTED_DEVICES[$k] ?? null)->filter()->values()->all();
        return array_merge($labels, self::lines($this->implanted_devices_other));
    }

    /** Split a multi-line text field into trimmed, non-empty points. */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function productReviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function favouriteDoctors()
    {
        return $this->belongsToMany(Doctor::class, 'favourites', 'patient_id', 'doctor_id')->withTimestamps();
    }
}
