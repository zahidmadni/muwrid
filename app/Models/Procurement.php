<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Procurement extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['performance_review' => 'array', 'last_notice_at' => 'datetime', 'closed_at' => 'datetime', 'escalated_at' => 'datetime',
        'cancelled_at' => 'datetime', 'expected_ready_on' => 'date', 'requested_fulfillment_date' => 'date', 'vendor_snapshot' => 'array'];

    /** Lifecycle shown to admins. Derived from the reminder, response and fulfilment fields on every save. */
    public const STATUSES = ['requested', 'accepted', 'change_requested', 'cancelled', 'ready_for_pickup', 'partially_ready', 'delivered', 'received', 'closed'];

    /** Days allowed to prepare goods when the vendor has no pickup SLA. */
    public const DEFAULT_PREP_DAYS = 2;

    public const CANCEL_REASONS = ['product_unavailable', 'quantity_unavailable', 'price_changed', 'discontinued', 'unable_to_prepare', 'delay', 'other'];

    protected static function booted(): void
    {
        static::creating(function (Procurement $task) {
            $vendor = $task->vendor;
            $task->requested_fulfillment_date ??= static::defaultDueDate($vendor, now());
            $task->vendor_snapshot ??= $vendor ? static::snapshotOf($vendor) : null;
        });
        static::created(fn (Procurement $task) => $task->updateQuietly(['number' => static::formatNumber($task->id)]));
        static::saving(function (Procurement $task) {
            $task->status = $task->deriveStatus();
        });
    }

    public static function formatNumber(int $id): string
    {
        return sprintf('PR-%06d', $id);
    }

    public static function defaultDueDate(?Vendor $vendor, \DateTimeInterface $from): string
    {
        $start = \Illuminate\Support\Carbon::instance($from);
        $due = $vendor?->pickup_sla_minutes ? $start->copy()->addMinutes($vendor->pickup_sla_minutes) : $start->copy()->addDays(self::DEFAULT_PREP_DAYS);

        return $due->toDateString();
    }

    /** Where and whom to contact, as it was when the request was sent. */
    public static function snapshotOf(Vendor $vendor): array
    {
        return [
            'name_en' => $vendor->name_en, 'name_ar' => $vendor->name_ar, 'mobile' => $vendor->mobile, 'whatsapp' => $vendor->whatsapp,
            'email' => $vendor->business_email, 'contact_role' => $vendor->contact_role, 'city' => $vendor->city, 'address' => $vendor->address,
            'latitude' => $vendor->latitude === null ? null : (float) $vendor->latitude, 'longitude' => $vendor->longitude === null ? null : (float) $vendor->longitude,
        ];
    }

    public function deriveStatus(): string
    {
        $orderStatus = $this->order_id ? Order::whereKey($this->order_id)->value('status') : null;
        if ($this->cancelled_at || in_array($this->reason, ['cancelled', 'reassigned', 'inactive', 'rejected'], true)
            || in_array($orderStatus, ['cancelled', 'rejected'], true)) {
            return 'cancelled';
        }
        if ($orderStatus === 'delivered' || ($this->reason === 'expired' && ! $this->fulfillment_status)) {
            return 'closed';
        }
        if (in_array($this->fulfillment_status, ['received', 'delivered', 'ready_for_pickup', 'partially_ready'], true)) {
            return $this->fulfillment_status;
        }
        if ($this->exists && $this->changes()->where('status', 'pending')->exists()) {
            return 'change_requested';
        }

        return $this->reason === 'acknowledged' ? 'accepted' : 'requested';
    }

    /** Re-derive after a related record (order, change request) moved. */
    public function refreshStatus(): void
    {
        $status = $this->deriveStatus();
        if ($status !== $this->status) {
            $this->updateQuietly(['status' => $status]);
        }
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function pickups()
    {
        return $this->hasMany(PickupTask::class);
    }

    public function notices()
    {
        return $this->hasMany(ProcurementNotice::class);
    }

    public function changes()
    {
        return $this->hasMany(ProcurementChange::class);
    }

    public function comments()
    {
        return $this->hasMany(ProcurementComment::class);
    }

    public function stop(string $reason, ?int $actor = null): void
    {
        if ($this->closed_at) {
            return;
        }
        $this->update(['closed_at' => now(), 'reason' => $reason, 'closed_by' => $actor]);
        $this->notices()->whereNotNull('retry_at')->update(['retry_at' => null, 'state' => 'stopped']);
    }
}
