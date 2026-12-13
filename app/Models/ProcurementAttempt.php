<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementAttempt extends Model
{
    protected $guarded = ['id'];

    public function notice()
    {
        return $this->belongsTo(ProcurementNotice::class, 'notice_id');
    }
}
