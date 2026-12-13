<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PackingRecord;
use App\Models\PickingLine;
use App\Models\PickingTask;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Outbound flow for a buyer order: picking from reserved warehouse stock, packing, and the
 * customer delivery that runs through the courier flow (FRD 1.1).
 */
class OutboundFulfilment
{
    /** Order statuses where warehouse work may start. */
    public const OPEN = ['approved', 'processing'];

    /** @return array<int, array{item: OrderItem, reserved: int}> keyed by order item id */
    public function availability(Order $order): array
    {
        $reserved = StockReservation::where('status', 'reserved')->whereIn('order_item_id', $order->items()->select('id'))
            ->selectRaw('order_item_id, SUM(quantity) as total')->groupBy('order_item_id')->pluck('total', 'order_item_id');

        return $order->items()->orderBy('id')->get()->mapWithKeys(fn (OrderItem $item) => [
            $item->id => ['item' => $item, 'reserved' => (int) ($reserved[$item->id] ?? 0)],
        ])->all();
    }

    /** Every line is covered by stock reserved for this order (warehouse stock or received vendor goods). */
    public function ready(Order $order): bool
    {
        $lines = $this->availability($order);

        return $lines !== [] && collect($lines)->every(fn ($line) => $line['reserved'] >= $line['item']->quantity);
    }

    public function activePicking(Order $order): ?PickingTask
    {
        return $order->pickingTasks()->where('status', '!=', 'cancelled')->latest('id')->first();
    }

    public function createPicking(Order $order, User $user): PickingTask
    {
        return DB::transaction(function () use ($order, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless(in_array($order->status, self::OPEN, true), 409);
            abort_if($this->activePicking($order), 409);
            if (! $this->ready($order)) {
                throw ValidationException::withMessages(['picking' => __('fulfilment.not_ready')]);
            }
            $task = $order->pickingTasks()->create(['status' => 'open', 'created_by' => $user->id]);
            $task->update(['number' => sprintf('PK-%06d', $task->id)]);
            foreach ($order->items()->orderBy('id')->get() as $item) {
                $task->lines()->create(['order_item_id' => $item->id, 'product_id' => $item->product_id, 'quantity' => $item->quantity,
                    'warehouse_location_id' => $this->location($item->product_id)]);
            }
            AdminAction::record('picking.created', $order, $task->number);

            return $task;
        });
    }

    /** Where the product was last put away (latest receipt into saleable stock). */
    private function location(int $productId): ?int
    {
        return StockMovement::where('product_id', $productId)->where('bucket', 'saleable')->where('quantity', '>', 0)
            ->whereNotNull('warehouse_location_id')->latest('id')->value('warehouse_location_id');
    }

    /**
     * Record picked quantities. Every newly picked unit consumes the order's reservation and leaves warehouse stock at once.
     * With $complete the task closes: lines not fully picked are recorded as short and block packing.
     *
     * @param  array<int, int|string|null>  $picked  line id => total picked so far
     */
    public function pick(int $taskId, array $picked, bool $complete, User $user): PickingTask
    {
        return DB::transaction(function () use ($taskId, $picked, $complete, $user) {
            $task = PickingTask::lockForUpdate()->findOrFail($taskId);
            abort_unless(in_array($task->status, ['open', 'short'], true), 409);
            abort_unless(in_array($task->order->status, self::OPEN, true), 409);
            $errors = [];
            foreach ($task->lines()->lockForUpdate()->get() as $line) {
                if (! array_key_exists($line->id, $picked) || $picked[$line->id] === null || $picked[$line->id] === '') {
                    continue;
                }
                $total = (int) $picked[$line->id];
                if ($total < $line->picked || $total > $line->quantity) {
                    $errors["picked.{$line->id}"] = __('fulfilment.pick_range', ['min' => $line->picked, 'max' => $line->quantity]);

                    continue;
                }
                if ($total > $line->picked) {
                    $this->consume($task, $line, $total - $line->picked, $user);
                    $line->update(['picked' => $total]);
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            if ($complete) {
                $short = 0;
                foreach ($task->lines()->get() as $line) {
                    $line->update(['short' => $line->quantity - $line->picked]);
                    $short += $line->quantity - $line->picked;
                }
                $task->update(['status' => $short ? 'short' : 'completed', 'completed_by' => $user->id, 'completed_at' => now()]);
                AdminAction::record($short ? 'picking.short' : 'picking.completed', $task->order, $task->number, ['short' => $short]);
            }

            return $task->fresh('lines');
        });
    }

    /** Take $quantity units of the line's reservation and out of warehouse stock. */
    private function consume(PickingTask $task, PickingLine $line, int $quantity, User $user): void
    {
        $product = Product::lockForUpdate()->findOrFail($line->product_id);
        if ((int) $product->warehouse_quantity < $quantity) {
            throw ValidationException::withMessages(["picked.{$line->id}" => __('fulfilment.not_in_stock', ['count' => (int) $product->warehouse_quantity])]);
        }
        $left = $quantity;
        foreach (StockReservation::where('order_item_id', $line->order_item_id)->where('status', 'reserved')->orderBy('id')->lockForUpdate()->get() as $reservation) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, $reservation->quantity);
            if ($take === $reservation->quantity) {
                $reservation->update(['status' => 'consumed']);
            } else {
                $reservation->update(['quantity' => $reservation->quantity - $take]);
                StockReservation::create(['order_item_id' => $line->order_item_id, 'product_id' => $line->product_id, 'quantity' => $take, 'status' => 'consumed']);
            }
            $left -= $take;
        }
        if ($left > 0) {
            throw ValidationException::withMessages(["picked.{$line->id}" => __('fulfilment.not_reserved')]);
        }
        $product->warehouse_quantity = (int) $product->warehouse_quantity - $quantity;
        $product->save();
        StockMovement::create(['product_id' => $product->id, 'warehouse_location_id' => $line->warehouse_location_id, 'bucket' => 'saleable',
            'quantity' => -$quantity, 'type' => 'pick', 'reference_type' => $task->getMorphClass(), 'reference_id' => $task->id,
            'user_id' => $user->id, 'note' => $task->number]);
    }

    /** Admin accepts a picking shortage: the missing units are released and packing may go ahead. */
    public function acceptShortage(int $taskId, string $note, User $user): PickingTask
    {
        return DB::transaction(function () use ($taskId, $note, $user) {
            $task = PickingTask::lockForUpdate()->findOrFail($taskId);
            abort_unless($task->status === 'short', 409);
            foreach ($task->lines()->where('short', '>', 0)->get() as $line) {
                StockReservation::where('order_item_id', $line->order_item_id)->where('status', 'reserved')->update(['status' => 'released']);
            }
            $task->update(['status' => 'completed', 'shortage_note' => $note]);
            AdminAction::record('picking.shortage_accepted', $task->order, $task->number, ['note' => $note, 'by' => $user->id]);

            return $task;
        });
    }

    /** @param array{cartons: int, weight_kg?: ?float, length_cm?: ?float, width_cm?: ?float, height_cm?: ?float, notes?: ?string} $data */
    public function pack(Order $order, array $data, ?UploadedFile $photo, User $user): PackingRecord
    {
        $path = $photo ? UploadStorage::storePrivate($photo, 'packing/'.$order->id, (string) \Illuminate\Support\Str::uuid()) : null;
        abort_if($photo && ! $path, 500);
        try {
            return DB::transaction(function () use ($order, $data, $path, $user) {
                $order = Order::lockForUpdate()->findOrFail($order->id);
                abort_unless(in_array($order->status, self::OPEN, true), 409);
                abort_if($order->packing()->exists(), 409);
                $task = $this->activePicking($order);
                if (! $task || $task->status !== 'completed') {
                    throw ValidationException::withMessages(['cartons' => __('fulfilment.pick_first')]);
                }
                $record = $order->packing()->create([...$data, 'picking_task_id' => $task->id, 'photo_path' => $path,
                    'packed_by' => $user->id, 'packed_at' => now()]);
                $record->update(['number' => sprintf('PKG-%06d', $record->id)]);
                if ($order->status === 'approved') {
                    $order->update(['status' => 'processing']);
                    AdminAction::record('order.status_updated', $order, 'Order '.$order->number.' changed from approved to processing.', ['before' => 'approved', 'after' => 'processing']);
                }
                AdminAction::record('packing.recorded', $order, $record->number, ['cartons' => $record->cartons]);

                return $record;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                UploadStorage::deletePrivate($path);
            }
            throw $exception;
        }
    }

    public function activeDelivery(Order $order): ?PickupTask
    {
        return $order->deliveries()->where('status', '!=', 'cancelled')->latest('id')->first();
    }

    public function createDelivery(Order $order, User $user): PickupTask
    {
        return DB::transaction(function () use ($order, $user) {
            $order = Order::lockForUpdate()->with('company', 'user', 'items.product')->findOrFail($order->id);
            abort_unless($order->status === 'processing' && $order->packing()->exists(), 409);
            abort_if($this->activeDelivery($order), 409);
            $warehouse = Warehouse::where('active', true)->orderBy('id')->first();
            $trip = $order->deliveries()->count() + 1;
            $pickup = PickupTask::create([
                'number' => sprintf('DL-%06d-%02d', $order->id, $trip), 'procurement_id' => null, 'order_id' => $order->id, 'revision' => 0,
                'direction' => 'delivery', 'created_by' => $user->id, 'status' => 'unassigned',
                'origin' => ['name_en' => $warehouse?->name ?? 'MUWRID', 'name_ar' => $warehouse?->name ?? 'موارد', 'address' => $warehouse?->address,
                    'city' => null, 'country' => null, 'latitude' => null, 'longitude' => null, 'mobile' => $warehouse?->contact_mobile, 'premises_photo' => null],
                'destination' => ['name_en' => $order->company?->name, 'name_ar' => $order->company?->name, 'contact' => $order->user?->name,
                    'department' => $order->department, 'address' => $order->delivery_address, 'city' => null, 'country' => null,
                    'latitude' => null, 'longitude' => null, 'mobile' => $order->user?->mobile],
                'contents' => $order->items->map(fn (OrderItem $item) => [
                    'item_id' => $item->id, 'product_id' => $item->product_id, 'name' => $item->name, 'sku' => $item->product?->sku,
                    'quantity' => $item->quantity, 'units_per_carton' => $item->product?->units_per_carton, 'weight_kg' => $item->product?->weight_kg,
                    'length_cm' => $item->product?->length_cm, 'width_cm' => $item->product?->width_cm, 'height_cm' => $item->product?->height_cm,
                ])->all(),
            ]);
            AdminAction::record('delivery.created', $order, $pickup->number);

            return $pickup;
        });
    }

    /** Called inside CourierPickupActions' transaction (and the carrier actions) when a delivery moves. */
    public function onDelivery(PickupTask $pickup, string $status, User $actor): void
    {
        if (! $pickup->isDelivery() || ! $pickup->order_id) {
            return;
        }
        $order = Order::lockForUpdate()->findOrFail($pickup->order_id);
        $to = match ($status) {
            'picked_up' => $order->status === 'processing' ? 'shipped' : null,
            'delivered' => $order->status === 'shipped' ? 'delivered' : null,
            default => null,
        };
        if ($status === 'delivered' && ! $pickup->receiver_name) {
            throw ValidationException::withMessages(['receiver_name' => __('fulfilment.receiver_required')]);
        }
        if ($to) {
            $before = $order->status;
            $order->update(['status' => $to]);
            AdminAction::record('order.status_updated', $order, 'Order '.$order->number.' changed from '.$before.' to '.$to.'.',
                ['before' => $before, 'after' => $to, 'by' => $actor->id, 'delivery' => $pickup->number]);
        }
    }

    /** Deliveries handed to a shipping company are moved on by delivery staff, with the same proof as couriers. */
    public function carrierStep(int $pickupId, string $step, User $user, ?UploadedFile $photo, ?string $receiver): PickupTask
    {
        $path = $photo ? UploadStorage::storePrivate($photo, 'pickup-proof/'.$pickupId) : null;
        try {
            return DB::transaction(function () use ($pickupId, $step, $user, $path, $receiver) {
                $pickup = PickupTask::lockForUpdate()->findOrFail($pickupId);
                abort_unless($pickup->isDelivery() && $pickup->shipping_company_id, 404);
                [$from, $to, $stamp] = $step === 'picked_up' ? [['assigned', 'accepted'], 'picked_up', 'picked_up_at'] : [['picked_up'], 'delivered', 'delivered_at'];
                abort_unless(in_array($pickup->status, $from, true), 409);
                $status = $pickup->status;
                $pickup->fill(['status' => $to, $stamp => now(), ...($to === 'delivered' ? ['receiver_name' => $receiver] : [])]);
                $this->onDelivery($pickup, $to, $user);
                $pickup->save();
                $pickup->events()->create(['user_id' => $user->id, 'type' => $to, 'from_status' => $status, 'to_status' => $to,
                    'note' => $to === 'delivered' ? __('fulfilment.received_by', ['name' => $receiver]) : null, 'photo_path' => $path]);

                return $pickup;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                UploadStorage::deletePrivate($path);
            }
            throw $exception;
        }
    }

    /** Cancelling or rejecting the order stops warehouse work that has not finished. */
    public function cancel(Order $order): void
    {
        // Units already picked are still in the warehouse (unless a delivery left with them): put them back into saleable stock.
        $left = PickupTask::where('order_id', $order->id)->where('direction', 'delivery')->whereIn('status', ['picked_up', 'delivered'])->exists();
        foreach ($left ? [] : $order->pickingTasks()->whereIn('status', ['open', 'short', 'completed'])->with('lines')->get() as $task) {
            foreach ($task->lines->where('picked', '>', 0) as $line) {
                Product::whereKey($line->product_id)->increment('warehouse_quantity', $line->picked);
                StockMovement::create(['product_id' => $line->product_id, 'warehouse_location_id' => $line->warehouse_location_id, 'bucket' => 'saleable',
                    'quantity' => $line->picked, 'type' => 'pick_return', 'reference_type' => $task->getMorphClass(), 'reference_id' => $task->id,
                    'note' => $task->number.' · '.$order->number]);
            }
            $task->update(['status' => 'cancelled']);
        }
        PickupTask::where('order_id', $order->id)->where('direction', 'delivery')
            ->whereIn('status', ['unassigned', 'assigned', 'accepted', 'exception'])->update(['status' => 'cancelled']);
    }

    /** Vendor goods received for an order are held for it, so picking can use them. */
    public function reserveReceived(int $orderItemId, int $productId, int $units): void
    {
        $item = OrderItem::with('order:id,status')->find($orderItemId);
        if (! $item || $units <= 0 || ! in_array($item->order?->status, ['pending', ...self::OPEN], true)) {
            return;
        }
        $held = (int) StockReservation::where('order_item_id', $item->id)->whereIn('status', ['reserved', 'consumed'])->sum('quantity');
        $take = min($units, $item->quantity - $held);
        if ($take > 0) {
            StockReservation::create(['order_item_id' => $item->id, 'product_id' => $productId, 'quantity' => $take]);
        }
    }
}
