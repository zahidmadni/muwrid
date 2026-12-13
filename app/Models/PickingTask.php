<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickingTask extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['completed_at' => 'datetime'];

    public const STATUSES = ['open', 'short', 'completed', 'cancelled'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function lines()
    {
        return $this->hasMany(PickingLine::class)->orderBy('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
