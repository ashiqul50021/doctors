<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A hospital's own doctor, listed on the package invoice. Not a platform user. */
class HospitalDoctor extends Model
{
    protected $guarded = [];

    protected $casts = ['package_ids' => 'array'];

    public function hospital()
    {
        return $this->belongsTo(PartnerHospital::class, 'partner_hospital_id');
    }

    /** Included in this package? (no selection = every package) */
    public function coversPackage(int $packageId): bool
    {
        $ids = array_map('intval', $this->package_ids ?? []);

        return !$ids || in_array($packageId, $ids, true);
    }
}
