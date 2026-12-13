<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Goods sent back to a vendor (FRD 9.2–9.4). */
class VendorReturn extends Model
{
    public const REASONS = ['damaged_defective', 'wrong_product', 'wrong_quantity', 'quality_issue', 'expired', 'vendor_packing', 'other'];

    /** Reasons that cannot be raised without photo evidence. */
    public const PHOTO_REASONS = ['damaged_defective', 'quality_issue', 'expired'];

    /** The happy path, in order; 'rejected' sits beside it. */
    public const FLOW = ['requested', 'pending_vendor_approval', 'approved', 'pickup_generated', 'picked', 'returned_to_vendor',
        'replacement_pending', 'replacement_received', 'closed'];

    public const DISPOSITIONS = ['return_to_vendor', 'credit_note', 'write_off'];

    protected $guarded = ['id'];

    protected $casts = ['replacement_required' => 'boolean', 'vendor_responded_at' => 'datetime', 'closed_at' => 'datetime'];

    public function lines()
    {
        return $this->hasMany(VendorReturnLine::class)->orderBy('id');
    }

    public function events()
    {
        return $this->hasMany(VendorReturnEvent::class)->orderBy('id');
    }

    public function files()
    {
        return $this->hasMany(VendorReturnFile::class)->orderBy('id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function procurement()
    {
        return $this->belongsTo(Procurement::class);
    }

    public function receivingNote()
    {
        return $this->belongsTo(ReceivingNote::class);
    }

    public function inboundPickup()
    {
        return $this->belongsTo(PickupTask::class, 'pickup_task_id');
    }

    public function returnPickup()
    {
        return $this->hasOne(PickupTask::class)->where('direction', 'return')->latest('id');
    }

    public function replacementPickup()
    {
        return $this->belongsTo(PickupTask::class, 'replacement_pickup_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Steps for the status stepper: the flow without the replacement steps when none is needed. */
    public function steps(): array
    {
        return array_values(array_filter(self::FLOW, fn ($step) => $this->replacement_required
            || ! in_array($step, ['replacement_pending', 'replacement_received'], true)));
    }
}
