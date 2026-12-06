<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerHospital extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function doctors()
    {
        return $this->hasMany(HospitalDoctor::class)->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** "20% off" and/or free-text details */
    public function discountLabel(): string
    {
        $parts = [];
        if ($this->discount_percent !== null) {
            $parts[] = rtrim(rtrim(number_format((float) $this->discount_percent, 2), '0'), '.') . '% off';
        }
        if ($this->discount_details) {
            $parts[] = $this->discount_details;
        }
        return implode(' — ', $parts);
    }
}
