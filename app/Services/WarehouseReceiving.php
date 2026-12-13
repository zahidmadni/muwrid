<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\ReceivingNote;
use App\Models\ReceivingNoteLine;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WarehouseLocation;
use App\Notifications\ReceivingDiscrepancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Warehouse receiving and inspection of delivered pickups (FRD 9.1). */
class WarehouseReceiving
{
    /** Open the GRN of a delivered pickup, creating the draft on first use. */
    public function open(int $pickupId, User $user): ReceivingNote
    {
        return DB::transaction(function () use ($pickupId, $user) {
            $pickup = PickupTask::with('procurement')->lockForUpdate()->findOrFail($pickupId);
            if ($note = ReceivingNote::where('pickup_task_id', $pickup->id)->first()) {
                return $note;
            }
            // Return pickups go to the vendor, not into the warehouse.
            abort_unless($pickup->status === 'delivered' && ($pickup->direction ?? 'inbound') === 'inbound', 409);
            $warehouses = \App\Models\Warehouse::where('active', true)->pluck('id');
            $note = ReceivingNote::create([
                'number' => 'GRN-TMP-'.Str::uuid(), 'pickup_task_id' => $pickup->id, 'procurement_id' => $pickup->procurement_id,
                'vendor_id' => $pickup->procurement?->vendor_id ?? $pickup->vendorReturn?->vendor_id, 'warehouse_id' => $warehouses->count() === 1 ? $warehouses->first() : null,
                'status' => 'draft', 'received_by' => $user->id,
            ]);
            $note->update(['number' => sprintf('GRN-%06d', $note->id)]);
            foreach ($pickup->contents as $line) {
                $note->lines()->create([
                    'product_id' => $line['product_id'], 'order_item_id' => $line['item_id'] ?? null,
                    'expected' => (int) $line['quantity'], 'accepted' => (int) $line['quantity'],
                ]);
            }
            AdminAction::record('receiving.opened', $note, $note->number, ['pickup_id' => $pickup->id]);

            return $note;
        }, 3);
    }

    /**
     * Save the counts and, when asked, complete the GRN in the same transaction.
     *
     * @param  array{warehouse_id?: ?int, notes?: ?string, lines: array<int, array<string, mixed>>}  $data
     * @param  array<int, UploadedFile>  $photos  keyed by line id
     */
    public function save(int $id, array $data, array $photos, User $user, bool $complete): ReceivingNote
    {
        $stored = [];
        foreach ($photos as $lineId => $photo) {
            $path = UploadStorage::storePrivate($photo, 'receiving/'.$id, Str::uuid().'.'.($photo->extension() ?: 'jpg'));
            abort_unless($path, 500);
            $stored[$lineId] = $path;
        }
        $replaced = [];

        try {
            $note = DB::transaction(function () use ($id, $data, $stored, $user, $complete, &$replaced) {
                $note = ReceivingNote::lockForUpdate()->findOrFail($id);
                abort_if($note->isCompleted(), 409);
                $note->fill(['warehouse_id' => $data['warehouse_id'] ?? null, 'notes' => ($data['notes'] ?? null) ?: null, 'received_by' => $user->id]);
                $lines = $note->lines()->lockForUpdate()->get()->keyBy('id');
                $locations = $note->warehouse_id
                    ? WarehouseLocation::where('warehouse_id', $note->warehouse_id)->where('active', true)->pluck('id')->all() : [];
                foreach ($data['lines'] as $lineId => $input) {
                    $line = $lines->get($lineId);
                    if (! $line) {
                        throw ValidationException::withMessages(['lines' => __('receiving.invalid_line')]);
                    }
                    $location = isset($input['warehouse_location_id']) ? (int) $input['warehouse_location_id'] : null;
                    if ($location && ! in_array($location, $locations, true)) {
                        throw ValidationException::withMessages(["lines.$lineId.warehouse_location_id" => __('receiving.invalid_location')]);
                    }
                    $line->fill([...array_map('intval', array_intersect_key($input, array_flip(ReceivingNoteLine::COUNTS))),
                        'accept_excess' => ! empty($input['accept_excess']), 'warehouse_location_id' => $location,
                        'notes' => ($input['notes'] ?? null) ?: null]);
                    if (isset($stored[$lineId])) {
                        if ($line->photo_path) {
                            $replaced[] = $line->photo_path;
                        }
                        $line->photo_path = $stored[$lineId];
                    }
                    $line->save();
                }
                if ($complete) {
                    $this->complete($note, $lines->values()->all(), $user);
                }
                $note->save();

                return $note;
            }, 3);
        } catch (\Throwable $exception) {
            foreach ($stored as $path) {
                UploadStorage::deletePrivate($path);
            }
            throw $exception;
        }
        foreach ($replaced as $path) {
            UploadStorage::deletePrivate($path);
        }
        if ($complete && $note->load('lines')->hasDiscrepancy()) {
            Notification::send(CourierPickupActions::admins(), new ReceivingDiscrepancy($note));
        }

        return $note;
    }

    /** @param  array<int, ReceivingNoteLine>  $lines */
    private function complete(ReceivingNote $note, array $lines, User $user): void
    {
        foreach ($lines as $line) {
            $errors = $this->problems($line, (bool) $note->warehouse_id);
            if ($errors) {
                throw ValidationException::withMessages(array_combine(array_map(fn ($key) => "lines.{$line->id}.$key", array_keys($errors)), $errors));
            }
        }
        $totals = ['saleable' => 0, 'blocked' => 0];
        foreach ($lines as $line) {
            $product = Product::lockForUpdate()->findOrFail($line->product_id);
            $move = fn (string $bucket, int $quantity, string $type) => StockMovement::create([
                'product_id' => $product->id, 'warehouse_location_id' => $line->warehouse_location_id, 'bucket' => $bucket,
                'quantity' => $quantity, 'type' => $type, 'reference_type' => $note->getMorphClass(), 'reference_id' => $note->id,
                'user_id' => $user->id, 'note' => $note->number,
            ]);
            if ($saleable = $line->saleable()) {
                $product->warehouse_quantity = (int) $product->warehouse_quantity + $saleable;
                $move('saleable', $saleable, 'receipt');
                if ($line->order_item_id && $note->procurement_id) {
                    app(OutboundFulfilment::class)->reserveReceived($line->order_item_id, $product->id, $saleable);
                }
            }
            if ($blocked = $line->blocked()) {
                $product->blocked_quantity = (int) $product->blocked_quantity + $blocked;
                $move('blocked', $blocked, 'quarantine');
            }
            $product->save();
            $totals['saleable'] += $saleable;
            $totals['blocked'] += $blocked;
        }
        $note->fill(['status' => 'completed', 'completed_at' => now(), 'received_by' => $user->id]);
        $note->save();
        AdminAction::record('receiving.completed', $note, $note->number, $totals);
        if ($note->procurement_id) {
            $this->settle(Procurement::lockForUpdate()->find($note->procurement_id));
        }
        app(VendorReturns::class)->onReceived($note->loadMissing('pickup'), $user);
    }

    /** Rules a line must meet before the GRN can be completed. */
    public function problems(ReceivingNoteLine $line, bool $hasWarehouse): array
    {
        $errors = [];
        if ($line->accepted + $line->damaged + $line->incorrect + $line->missing !== $line->expected) {
            $errors['accepted'] = __('receiving.rule_sum', ['expected' => $line->expected]);
        }
        if ($line->damaged + $line->incorrect + $line->missing > 0 && ! $line->notes) {
            $errors['notes'] = __('receiving.rule_note');
        }
        if ($line->saleable() > 0 && (! $hasWarehouse || ! $line->warehouse_location_id)) {
            $errors['warehouse_location_id'] = __('receiving.rule_location');
        }

        return $errors;
    }

    /** Close the procurement once every pickup is delivered and received, and feed vendor performance. */
    private function settle(?Procurement $task): void
    {
        if (! $task) {
            return;
        }
        $pickups = $task->pickups()->where('status', '!=', 'cancelled')->get(['id', 'status']);
        $received = ReceivingNote::whereIn('pickup_task_id', $pickups->pluck('id'))->where('status', 'completed')->count();
        if (in_array($task->fulfillment_status, ['ready_for_pickup', 'delivered'], true)
            && $pickups->every(fn ($pickup) => $pickup->status === 'delivered') && $received === $pickups->count()) {
            $task->fulfillment_status = 'received';
        }

        // Vendor performance: accuracy = correct / received, damage = (received - rejected) / received.
        $lines = ReceivingNoteLine::whereHas('note', fn ($q) => $q->where('procurement_id', $task->id)->where('status', 'completed'))
            ->get(['expected', 'damaged', 'incorrect', 'missing']);
        $expected = (int) $lines->sum('expected');
        if ($expected > 0) {
            $task->performance_review = [...($task->performance_review ?? []),
                'received' => $expected,
                'correct' => $expected - (int) $lines->sum('incorrect') - (int) $lines->sum('missing'),
                'rejected' => (int) $lines->sum('damaged'),
            ];
        }
        $task->save();
    }
}
