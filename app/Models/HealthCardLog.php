<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthCardLog extends Model
{
    protected $guarded = [];

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_user_id');
    }
}
