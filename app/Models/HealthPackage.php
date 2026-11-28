<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'badge_label',
        'icon',
        'test_count',
        'features',
        'price',
        'price_label',
        'link',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Sample packages shown while no package has been added in the admin panel. */
    public static function demoPackages(): \Illuminate\Support\Collection
    {
        return collect([
            (object)[
                'is_featured' => false,
                'icon' => 'fas fa-heartbeat',
                'badge_label' => 'BASIC CHECKUP',
                'title' => 'Basic Health Checkup',
                'test_count' => 15,
                'features' => ['CBC Test', 'Blood Sugar Test', 'Lipid Profile', 'Doctor Consultation'],
                'price' => 1500,
                'price_label' => 'Per Package',
                'link' => route('ecommerce.products')
            ],
            (object)[
                'is_featured' => true,
                'icon' => 'fas fa-shield-alt',
                'badge_label' => 'RECOMMENDED',
                'title' => 'Comprehensive Health',
                'test_count' => 35,
                'features' => ['Full Body Checkup', 'ECG & X-Ray', 'Kidney & Liver Function', 'Free Follow-up'],
                'price' => 3500,
                'price_label' => 'Per Package',
                'link' => route('ecommerce.products')
            ],
            (object)[
                'is_featured' => false,
                'icon' => 'fas fa-user-md',
                'badge_label' => 'SENIOR CARE',
                'title' => 'Senior Citizen Package',
                'test_count' => 45,
                'features' => ['Complete Blood Profile', 'Cardiac Checkup', 'Bone Density Test', 'Specialist Advice'],
                'price' => 4800,
                'price_label' => 'Per Package',
                'link' => route('ecommerce.products')
            ],
            (object)[
                'is_featured' => false,
                'icon' => 'fas fa-female',
                'badge_label' => 'WOMEN CARE',
                'title' => 'Women Wellness Check',
                'test_count' => 25,
                'features' => ['Thyroid Profile', 'Vitamin D3 & B12', 'Gynaecology Consultation', 'USG Screening'],
                'price' => 2900,
                'price_label' => 'Per Package',
                'link' => route('ecommerce.products')
            ]
        
        ]);
    }
}
