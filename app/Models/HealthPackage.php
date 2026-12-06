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
        'tests',
        'discount_percent',
        'doctor_fee',
        'coupon_discount',
    ];

    protected $casts = [
        'features' => 'array',
        'tests' => 'array',
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function packageHospitals()
    {
        return $this->hasMany(HealthPackageHospital::class)->with('hospital')->orderBy('id');
    }

    /** Tests that make up the invoice: [{name, price}]. */
    public function testList(): array
    {
        return collect($this->tests ?? [])
            ->filter(fn ($t) => trim((string) ($t['name'] ?? '')) !== '')
            ->map(fn ($t) => ['name' => trim($t['name']), 'price' => round((float) ($t['price'] ?? 0), 2)])
            ->values()->all();
    }

    /** Total price, discount on the total, doctor fee, total payable. */
    public function invoiceAmounts(bool $coupon = false): array
    {
        $subtotal = round((float) collect($this->testList())->sum('price'), 2);
        $discount = round($subtotal * (float) $this->discount_percent / 100, 2);
        $fee = round((float) $this->doctor_fee, 2);
        // Fixed agent-coupon discount, never more than what is left after the normal discount.
        $couponOff = $coupon ? min(round((float) $this->coupon_discount, 2), round($subtotal - $discount, 2)) : 0.0;

        return [
            'subtotal' => $subtotal,
            'discount_percent' => (float) $this->discount_percent,
            'discount_amount' => $discount,
            'coupon_discount' => $couponOff,
            'doctor_fee' => $fee,
            'total_payable' => round($subtotal - $discount - $couponOff + $fee, 2),
        ];
    }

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
