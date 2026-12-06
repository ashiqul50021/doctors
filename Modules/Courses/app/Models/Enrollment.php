<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    /** Statuses that grant access to locked lessons. 'pending' = awaiting payment. */
    public const ACCESS_STATUSES = ['active', 'completed'];

    protected $guarded = [];

    protected $casts = [
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function hasAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function agent()
    {
        return $this->belongsTo(\Modules\Agents\Models\Agent::class);
    }
}
