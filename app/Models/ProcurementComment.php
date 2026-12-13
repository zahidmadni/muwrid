<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementComment extends Model
{
    protected $guarded = ['id'];

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
