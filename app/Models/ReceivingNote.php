<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A goods received note (GRN): what the warehouse counted for one delivered pickup. */
class ReceivingNote extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['completed_at' => 'datetime'];

    public function lines()
    {
        return $this->hasMany(ReceivingNoteLine::class)->orderBy('id');
    }

    public function pickup()
    {
        return $this->belongsTo(PickupTask::class, 'pickup_task_id');
    }

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /** True when any line was damaged, wrong, short or over. Uses loaded lines if present. */
    public function hasDiscrepancy(): bool
    {
        return $this->lines->contains(fn (ReceivingNoteLine $line) => $line->hasDiscrepancy());
    }

    public function scopeWithDiscrepancy($query)
    {
        return $query->whereHas('lines', fn ($lines) => $lines->where(fn ($q) => $q->where('damaged', '>', 0)
            ->orWhere('incorrect', '>', 0)->orWhere('missing', '>', 0)->orWhere('excess', '>', 0)));
    }
}
