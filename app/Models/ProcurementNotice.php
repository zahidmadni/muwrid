<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementNotice extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['retry_at' => 'datetime'];

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function attemptsLog()
    {
        return $this->hasMany(ProcurementAttempt::class, 'notice_id');
    }
}
