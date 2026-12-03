<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One discounted hospital visit. The hospital enters the bill, the patient confirms it,
 * the hospital pays us the commission, and only then does the agent's share reach the wallet.
 */
class HospitalRedemption extends Model
{
    protected $guarded = [];

    protected $casts = [
        'visit_date' => 'date',
        'verified_at' => 'datetime',
        'received_at' => 'datetime',
        'agent_credited_at' => 'datetime',
        'bill_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'patient_pays' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'agent_amount' => 'decimal:2',
    ];

    public function hospital()
    {
        return $this->belongsTo(PartnerHospital::class, 'partner_hospital_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function card()
    {
        return $this->belongsTo(HealthCard::class, 'health_card_id');
    }

    public function agent()
    {
        return $this->belongsTo(\Modules\Agents\Models\Agent::class);
    }

    /** Work out every amount from the bill and the three rates. */
    public static function amounts(float $bill, float $discountPct, float $commissionPct, float $agentRate): array
    {
        $discount = round($bill * $discountPct / 100, 2);
        $commission = round($bill * $commissionPct / 100, 2);
        $agent = round($commission * $agentRate / 100, 2);

        return [
            'discount_amount' => $discount,
            'patient_pays' => round($bill - $discount, 2),
            'commission_amount' => $commission,
            'agent_amount' => $agent,
        ];
    }

    public function ourNet(): float
    {
        return round((float) $this->commission_amount - (float) $this->agent_amount, 2);
    }
}
