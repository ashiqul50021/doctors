<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One hospital inside one health package: its commission % for this package and its doctors. */
class HealthPackageHospital extends Model
{
    protected $guarded = [];

    protected $casts = ['doctors' => 'array', 'commission_percent' => 'decimal:2'];

    public function package()
    {
        return $this->belongsTo(HealthPackage::class, 'health_package_id');
    }

    public function hospital()
    {
        return $this->belongsTo(PartnerHospital::class, 'partner_hospital_id');
    }

    /** Doctors as the invoice stores them. */
    public function doctorList(): array
    {
        return collect($this->doctors ?? [])->map(fn ($n) => ['name' => trim((string) $n), 'degree' => null, 'speciality' => null])
            ->filter(fn ($d) => $d['name'] !== '')->values()->all();
    }
}
