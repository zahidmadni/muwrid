<?php

namespace App\Models;

use App\Services\ProcurementReminders;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];

    public const TRANSITIONS = [
        'pending' => ['approved', 'rejected', 'cancelled'],
        'approved' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [], 'rejected' => [], 'cancelled' => [],
    ];

    protected static function booted(): void
    {
        static::updated(function (Order $order) {
            if ($order->wasChanged('status')) {
                app(ProcurementReminders::class)->closeOrder($order);
                $order->procurements()->get()->each->refreshStatus();
                if (in_array($order->status, ['cancelled', 'rejected'], true)) {
                    app(\App\Services\StockRouting::class)->release($order);
                    app(\App\Services\OutboundFulfilment::class)->cancel($order);
                    PickupTask::whereIn('procurement_id', $order->procurements()->select('id'))
                        ->whereIn('status', ['assigned', 'unassigned', 'accepted', 'exception'])->update(['status' => 'cancelled']);
                }
            }
        });
    }

    public function fulfillmentTimeline(): array
    {
        $milestones = ['approved', 'processing', 'shipped', 'delivered'];
        $events = AdminAction::whereMorphedTo('subject', $this)->where('action', 'order.status_updated')->oldest('id')->get();
        $timestamps = [];
        $evidence = [$this->status];
        foreach ($events as $event) {
            $before = $event->changes['before'] ?? null;
            $after = $event->changes['after'] ?? null;
            if ($before !== null) {
                $evidence[] = $before;
            }
            if ($after !== null) {
                $evidence[] = $after;
                $timestamps[$after] = $event->created_at?->toIso8601String();
            }
        }

        $lastReached = -1;
        foreach ($milestones as $position => $status) {
            if (in_array($status, $evidence, true)) {
                $lastReached = $position;
            }
        }
        $endedEarly = in_array($this->status, ['cancelled', 'rejected'], true);
        $exceptional = array_values(array_intersect($evidence, ['backorder', 'on_hold', 'change_requested', 'ready_for_pickup', 'rejected', 'cancelled']));
        $future = array_slice($milestones, $lastReached + 1);
        $statuses = [...array_slice($milestones, 0, $lastReached + 1), ...array_unique($exceptional), ...$future];

        return array_map(fn ($status) => [
            'status' => $status,
            'at' => $timestamps[$status] ?? null,
            'state' => match (true) {
                $status === $this->status => 'current',
                ! in_array($status, $future, true) => 'completed',
                $endedEarly => 'skipped',
                default => 'upcoming',
            },
        ], $statuses);
    }

    public static function vendorListing(Vendor $vendor)
    {
        return static::query()->leftJoin('procurements as procurement', function ($join) use ($vendor) {
            $join->on('procurement.order_id', '=', 'orders.id')->where('procurement.vendor_id', $vendor->id);
        })->select('orders.id', 'orders.number', 'orders.created_at')
            ->selectRaw("CASE WHEN procurement.cancelled_at IS NOT NULL THEN 'cancelled'
                WHEN EXISTS (SELECT 1 FROM procurement_changes WHERE procurement_changes.procurement_id = procurement.id
                    AND procurement_changes.status = 'pending') THEN 'change_requested'
                WHEN orders.status IN ('approved','processing') AND procurement.fulfillment_status = 'ready_for_pickup'
                THEN 'ready_for_pickup'
                WHEN orders.status IN ('approved','processing') AND procurement.fulfillment_status = 'delivered'
                THEN 'warehouse_delivered'
                WHEN orders.status IN ('approved','processing') AND procurement.fulfillment_status = 'received'
                THEN 'warehouse_received' ELSE orders.status END AS status");
    }

    /** Whether any order already uses this reference, ignoring letter case. */
    public static function referenceTaken(string $reference): bool
    {
        return static::whereRaw('LOWER(reference) = ?', [mb_strtolower($reference)])->exists();
    }

    /** A new reference no order uses yet: REF-yymmdd-XXXXX (date in the app's time zone). */
    public static function generateReference(): string
    {
        do {
            $reference = 'REF-'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(5));
        } while (static::referenceTaken($reference));

        return $reference;
    }

    public function nextStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function procurements()
    {
        return $this->hasMany(Procurement::class);
    }

    public function pickingTasks()
    {
        return $this->hasMany(PickingTask::class)->orderBy('id');
    }

    public function packing()
    {
        return $this->hasOne(PackingRecord::class);
    }

    /** Warehouse → customer trips run through the courier flow. */
    public function deliveries()
    {
        return $this->hasMany(PickupTask::class)->where('direction', 'delivery')->orderBy('id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /** The admin who created or imported the order on the buyer's behalf. */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
