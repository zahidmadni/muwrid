<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickupEvent extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['photo_path'];

    public function pickup()
    {
        return $this->belongsTo(PickupTask::class, 'pickup_task_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
