<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\PickupReady;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class PickupWorkflow
{
    public static function eligible(Order $order, ?Procurement $task): bool
    {
        return in_array($order->status, ['approved', 'processing'], true)
            && ! in_array($task?->reason, ['cancelled', 'expired', 'reassigned', 'inactive', 'rejected'], true)
            && $task?->fulfillment_status !== 'ready_for_pickup'
            && ! $task?->cancelled_at
            && ! ($task && $task->changes()->where('status', 'pending')->exists());
    }

    public static function remaining($items, $pickups): array
    {
        $remaining = $items->mapWithKeys(fn ($item) => [$item->id => $item->requestedQuantity()])->all();
        foreach ($pickups as $pickup) {
            foreach ($pickup->contents as $line) {
                $id = $line['item_id'];
                if (isset($remaining[$id])) {
                    $remaining[$id] -= $line['quantity'];
                }
            }
        }

        return $remaining;
    }

    public function ready(Order $order, Vendor $vendor, array $data, User $actor): PickupTask
    {
        return DB::transaction(function () use ($order, $vendor, $data, $actor) {
            // Serialize even the first pickup for older orders without a procurement.
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $items = $order->items()->forVendor($vendor)->with('product')->lockForUpdate()->get()->keyBy('id');
            abort_if($items->isEmpty(), 404);
            $task = $order->procurements()->firstOrCreate(['vendor_id' => $vendor->id]);
            $task = Procurement::lockForUpdate()->findOrFail($task->id);
            $pickups = $task->pickups()->lockForUpdate()->get();
            $revision = (int) $data['revision'];
            $quantities = array_filter(array_map('intval', $data['quantities']));
            if ($existing = $pickups->firstWhere('revision', $revision)) {
                abort_unless(collect($existing->contents)->pluck('quantity', 'item_id')->all() == $quantities, 409);

                return $existing;
            }
            abort_unless(self::eligible($order, $task) && $revision === $pickups->count(), 409);
            $remaining = self::remaining($items, $pickups);
            if (! $quantities || array_diff_key($quantities, $remaining)) {
                throw ValidationException::withMessages(['quantities' => __('pickups.invalid')]);
            }
            $contents = [];
            foreach ($quantities as $id => $quantity) {
                if ($quantity > $remaining[$id]) {
                    throw ValidationException::withMessages(['quantities' => __('pickups.invalid')]);
                }
                $remaining[$id] -= $quantity;
                $item = $items[$id];
                $product = $item->product;
                $contents[] = ['item_id' => $id, 'product_id' => $product->id, 'name' => $item->name, 'sku' => $product->sku,
                    'quantity' => $quantity, 'units_per_carton' => $product->units_per_carton, 'weight_kg' => $product->weight_kg,
                    'length_cm' => $product->length_cm, 'width_cm' => $product->width_cm, 'height_cm' => $product->height_cm];
            }
            $sla = $vendor->pickup_sla_minutes;
            $pickup = $task->pickups()->create([
                'number' => sprintf('PU-%06d-%02d', $task->id, $revision + 1), 'revision' => $revision, 'created_by' => $actor->id,
                'origin' => $vendor->only('name_en', 'name_ar', 'address', 'city', 'country', 'latitude', 'longitude', 'mobile', 'premises_photo'),
                'contents' => $contents, 'sla_minutes' => $sla, 'due_at' => $sla ? now()->addMinutes((int) $sla) : null,
                'status' => 'unassigned', ...array_intersect_key($data, array_flip(['instructions', 'cartons', 'weight_kg', 'dimensions'])),
            ]);
            $task->stop('ready_for_pickup', $actor->id);
            $task->update(['fulfillment_status' => max($remaining) > 0 ? 'partially_ready' : 'ready_for_pickup']);
            $admins = User::where('is_active', true)->whereHas('platformRoles', fn ($role) => $role->where(function ($query) {
                $query->where('roles.name', PlatformAccess::ROLE)->orWhereHas('permissions', fn ($p) => $p->where('name', 'admin.orders'));
            }))->get();
            Notification::send($admins, new PickupReady($pickup));
            AdminAction::record('pickup.ready',$pickup,$pickup->number);

            return $pickup;
        }, 3);
    }
}
