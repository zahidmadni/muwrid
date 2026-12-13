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
use App\Models\Vendor;
use App\Models\VendorReturn;
use App\Models\VendorReturnLine;
use App\Models\Warehouse;
use App\Notifications\VendorReturnUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Vendor returns workflow (FRD 9.2–9.4). Every status change is locked, checked and logged. */
class VendorReturns
{
    /**
     * @param  array{vendor_id: int, receiving_note_id?: ?int, reason: string, reason_note?: ?string, inspection_notes?: ?string,
     *     replacement_required?: bool, lines: array<int, array{product_id: int, quantity: int, receiving_note_line_id?: ?int}>}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function create(array $data, array $files, User $user): VendorReturn
    {
        if ($data['reason'] === 'other' && blank($data['reason_note'] ?? null)) {
            throw ValidationException::withMessages(['reason_note' => __('returns.rule_note')]);
        }
        if (in_array($data['reason'], VendorReturn::PHOTO_REASONS, true)
            && ! collect($files)->contains(fn (UploadedFile $file) => str_starts_with((string) $file->getMimeType(), 'image/'))) {
            throw ValidationException::withMessages(['files' => __('returns.rule_photo')]);
        }
        $lines = collect($data['lines'])->filter(fn ($line) => (int) ($line['quantity'] ?? 0) > 0)->values();
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => __('returns.rule_lines')]);
        }

        $stored = $this->store($files, 'returns/new');
        try {
            return DB::transaction(function () use ($data, $lines, $stored, $user) {
                $vendor = Vendor::findOrFail($data['vendor_id']);
                $note = isset($data['receiving_note_id']) ? ReceivingNote::lockForUpdate()->findOrFail($data['receiving_note_id']) : null;
                if ($note) {
                    abort_unless($note->isCompleted() && $note->vendor_id === $vendor->id, 409);
                }
                $products = Product::whereIn('id', $lines->pluck('product_id'))->get()->keyBy('id');
                foreach ($lines as $i => $line) {
                    $product = $products->get($line['product_id']);
                    if (! $product || $product->vendor_id !== $vendor->id) {
                        throw ValidationException::withMessages(["lines.$i.product_id" => __('returns.rule_product')]);
                    }
                    if ($note) {
                        $source = ReceivingNoteLine::where('receiving_note_id', $note->id)->find($line['receiving_note_line_id'] ?? 0);
                        $already = VendorReturnLine::where('receiving_note_line_id', $source?->id)
                            ->whereHas('vendorReturn', fn ($q) => $q->where('status', '!=', 'rejected'))->sum('quantity');
                        if (! $source || $source->product_id !== $product->id || (int) $line['quantity'] > $source->blocked() - $already) {
                            throw ValidationException::withMessages(["lines.$i.quantity" => __('returns.rule_quantity')]);
                        }
                    }
                }
                $return = VendorReturn::create([
                    'number' => 'RTN-TMP-'.Str::uuid(), 'vendor_id' => $vendor->id, 'procurement_id' => $note?->procurement_id,
                    'receiving_note_id' => $note?->id, 'pickup_task_id' => $note?->pickup_task_id, 'status' => 'requested',
                    'reason' => $data['reason'], 'reason_note' => ($data['reason_note'] ?? null) ?: null,
                    'inspection_notes' => ($data['inspection_notes'] ?? null) ?: null,
                    'replacement_required' => (bool) ($data['replacement_required'] ?? false), 'created_by' => $user->id,
                ]);
                $return->update(['number' => sprintf('RTN-%06d', $return->id)]);
                foreach ($lines as $line) {
                    $return->lines()->create(['product_id' => $line['product_id'], 'quantity' => (int) $line['quantity'],
                        'receiving_note_line_id' => $note ? ($line['receiving_note_line_id'] ?? null) : null]);
                }
                foreach ($stored as [$path, $name]) {
                    $return->files()->create(['user_id' => $user->id, 'side' => 'warehouse', 'path' => $path, 'name' => $name]);
                }
                $this->log($return, $user, null, 'requested', $return->reason_note);
                AdminAction::record('vendor_return.created', $return, $return->number);

                return $return;
            }, 3);
        } catch (\Throwable $exception) {
            $this->discard($stored);
            throw $exception;
        }
    }

    public function sendToVendor(int $id, User $user): VendorReturn
    {
        $return = $this->move($id, $user, ['requested'], 'pending_vendor_approval');
        Notification::send($this->vendorUsers($return->vendor), new VendorReturnUpdate($return, 'sent'));

        return $return;
    }

    /** The vendor (or an admin on its behalf, with a note) answers the request. */
    public function respond(int $id, User $user, bool $approve, ?string $response, ?Vendor $vendor = null): VendorReturn
    {
        if (! $approve && blank($response)) {
            throw ValidationException::withMessages(['response' => __('returns.rule_response')]);
        }
        if (! $vendor && blank($response)) {
            throw ValidationException::withMessages(['response' => __('returns.rule_behalf')]);
        }
        $return = $this->move($id, $user, ['pending_vendor_approval'], $approve ? 'approved' : 'rejected', $response,
            function (VendorReturn $return) use ($vendor, $approve, $response) {
                abort_if($vendor && $return->vendor_id !== $vendor->id, 404);
                if ($vendor) {
                    $return->fill(['vendor_response' => $response ?: null, 'vendor_responded_at' => now()]);
                }
                if (! $approve) {
                    $return->rejected_reason = $response;
                }
            });
        if ($vendor) {
            Notification::send(CourierPickupActions::admins(), new VendorReturnUpdate($return, $approve ? 'approved' : 'rejected'));
        } else {
            Notification::send($this->vendorUsers($return->vendor), new VendorReturnUpdate($return, 'approved'));
        }

        return $return;
    }

    /** Create the warehouse → vendor pickup the couriers will run. */
    public function generatePickup(int $id, User $user): VendorReturn
    {
        return $this->move($id, $user, ['approved'], 'pickup_generated', null, function (VendorReturn $return) use ($user) {
            $return->load('lines.product', 'vendor', 'receivingNote.warehouse');
            $warehouse = $return->receivingNote?->warehouse ?? Warehouse::where('active', true)->orderBy('id')->first();
            $vendor = $return->vendor;
            PickupTask::create([
                'number' => sprintf('RP-%06d', $return->id), 'procurement_id' => null, 'revision' => 0, 'direction' => 'return',
                'vendor_return_id' => $return->id, 'created_by' => $user->id, 'status' => 'unassigned',
                'origin' => ['name_en' => $warehouse?->name ?? 'MUWRID', 'name_ar' => $warehouse?->name ?? 'موارد',
                    'address' => $warehouse?->address, 'city' => null, 'country' => null, 'latitude' => null, 'longitude' => null,
                    'mobile' => $warehouse?->contact_mobile, 'premises_photo' => null],
                'destination' => $vendor->only('name_en', 'name_ar', 'address', 'city', 'country', 'latitude', 'longitude', 'mobile'),
                'contents' => $this->contents($return),
            ]);
        });
    }

    /** Called by CourierPickupActions inside its transaction when a return pickup moves. */
    public function onPickup(PickupTask $pickup, string $status, User $courier): void
    {
        if (! $pickup->isReturn() || ! $pickup->vendor_return_id) {
            return;
        }
        if ($status === 'picked_up') {
            $this->move($pickup->vendor_return_id, $courier, ['pickup_generated'], 'picked', null, null, false);
        } elseif ($status === 'delivered') {
            $return = $this->move($pickup->vendor_return_id, $courier, ['picked'], 'returned_to_vendor', null,
                fn (VendorReturn $return) => $this->ship($return, $courier), false);
            DB::afterCommit(fn () => Notification::send($this->vendorUsers($return->vendor), new VendorReturnUpdate($return, 'returned_to_vendor')));
        }
    }

    public function requestReplacement(int $id, User $user, ?string $note): VendorReturn
    {
        $return = $this->move($id, $user, ['returned_to_vendor'], 'replacement_pending', $note,
            fn (VendorReturn $return) => abort_unless($return->replacement_required, 409));
        Notification::send($this->vendorUsers($return->vendor), new VendorReturnUpdate($return, 'replacement_requested'));

        return $return;
    }

    /** The vendor has the replacement goods ready: an inbound pickup brings them to the warehouse. */
    public function replacementReady(int $id, User $user, Vendor $vendor, ?string $note): VendorReturn
    {
        $return = $this->move($id, $user, ['replacement_pending'], 'replacement_pending', $note ?: __('returns.events.replacement_ready'),
            function (VendorReturn $return) use ($vendor, $user) {
                abort_if($return->vendor_id !== $vendor->id, 404);
                abort_if($return->replacement_pickup_id, 409);
                $return->load('lines.product');
                $pickup = PickupTask::create([
                    'number' => sprintf('RPL-%06d', $return->id), 'procurement_id' => null, 'revision' => 0, 'direction' => 'inbound',
                    'vendor_return_id' => $return->id, 'created_by' => $user->id, 'status' => 'unassigned',
                    'origin' => $vendor->only('name_en', 'name_ar', 'address', 'city', 'country', 'latitude', 'longitude', 'mobile', 'premises_photo'),
                    'contents' => $this->contents($return), 'sla_minutes' => $vendor->pickup_sla_minutes,
                    'due_at' => $vendor->pickup_sla_minutes ? now()->addMinutes((int) $vendor->pickup_sla_minutes) : null,
                ]);
                $return->replacement_pickup_id = $pickup->id;
            });
        Notification::send(CourierPickupActions::admins(), new VendorReturnUpdate($return, 'replacement_ready'));

        return $return;
    }

    /** Admin confirms the replacement arrived without a receiving note. */
    public function markReplacementReceived(int $id, User $user, ?string $note): VendorReturn
    {
        return $this->move($id, $user, ['replacement_pending'], 'replacement_received', $note);
    }

    /** Called by WarehouseReceiving when a receiving note completes. */
    public function onReceived(ReceivingNote $note, User $user): void
    {
        $pickup = $note->pickup;
        if (! $pickup || $pickup->isReturn() || ! $pickup->vendor_return_id) {
            return;
        }
        $return = VendorReturn::lockForUpdate()->find($pickup->vendor_return_id);
        if ($return && $return->status === 'replacement_pending' && $return->replacement_pickup_id === $pickup->id) {
            $this->move($return->id, $user, ['replacement_pending'], 'replacement_received', $note->number, null, false);
        }
    }

    public function close(int $id, User $user, string $disposition, ?int $cost, ?string $note): VendorReturn
    {
        return $this->move($id, $user, ['returned_to_vendor', 'replacement_received', 'rejected'], 'closed', $note,
            function (VendorReturn $return) use ($disposition, $cost) {
                abort_if($return->status === 'returned_to_vendor' && $return->replacement_required, 409);
                $return->fill(['disposition' => $disposition, 'return_cost' => $cost, 'closed_at' => now()]);
            });
    }

    /** @param  array<int, UploadedFile>  $files */
    public function attach(int $id, User $user, string $side, array $files): void
    {
        $stored = $this->store($files, 'returns/'.$id);
        try {
            DB::transaction(function () use ($id, $user, $side, $stored) {
                $return = VendorReturn::lockForUpdate()->findOrFail($id);
                abort_if($return->status === 'closed', 409);
                foreach ($stored as [$path, $name]) {
                    $return->files()->create(['user_id' => $user->id, 'side' => $side, 'path' => $path, 'name' => $name]);
                }
            });
        } catch (\Throwable $exception) {
            $this->discard($stored);
            throw $exception;
        }
    }

    /**
     * Lock, check the current status, apply, and log one transition.
     *
     * @param  array<int, string>  $from
     */
    private function move(int $id, User $user, array $from, string $to, ?string $note = null, ?callable $apply = null, bool $own = true): VendorReturn
    {
        $work = function () use ($id, $user, $from, $to, $note, $apply) {
            $return = VendorReturn::with('vendor')->lockForUpdate()->findOrFail($id);
            abort_unless(in_array($return->status, $from, true), 409);
            $before = $return->status;
            if ($apply) {
                $apply($return);
            }
            $return->status = $to;
            $return->save();
            $this->log($return, $user, $before, $to, $note);

            return $return;
        };

        return $own ? DB::transaction($work, 3) : $work();
    }

    private function log(VendorReturn $return, User $user, ?string $from, ?string $to, ?string $note): void
    {
        $return->events()->create(['user_id' => $user->id, 'from_status' => $from, 'to_status' => $to, 'note' => $note ?: null]);
    }

    /** Goods left the warehouse: take them out of quarantine (then saleable stock, if needed) and feed vendor performance. */
    private function ship(VendorReturn $return, User $courier): void
    {
        $total = 0;
        foreach ($return->lines as $line) {
            $product = Product::lockForUpdate()->find($line->product_id);
            if (! $product) {
                continue;
            }
            $blocked = min((int) $product->blocked_quantity, $line->quantity);
            $saleable = min((int) $product->warehouse_quantity, $line->quantity - $blocked);
            $move = fn (string $bucket, int $quantity) => StockMovement::create([
                'product_id' => $product->id, 'bucket' => $bucket, 'quantity' => -$quantity, 'type' => 'return_to_vendor',
                'reference_type' => $return->getMorphClass(), 'reference_id' => $return->id, 'user_id' => $courier->id, 'note' => $return->number,
            ]);
            if ($blocked) {
                $product->blocked_quantity = $product->blocked_quantity - $blocked;
                $move('blocked', $blocked);
            }
            if ($saleable) {
                $product->warehouse_quantity = $product->warehouse_quantity - $saleable;
                $move('saleable', $saleable);
            }
            $product->save();
            $total += $line->quantity;
        }
        // Returns raised after receiving (not from a receiving note) count against the vendor's damage rate.
        if ($return->procurement_id && ! $return->receiving_note_id && $total) {
            $task = Procurement::lockForUpdate()->find($return->procurement_id);
            if ($task) {
                $review = $task->performance_review ?? [];
                $task->performance_review = [...$review, 'returned' => (int) ($review['returned'] ?? 0) + $total];
                $task->save();
            }
        }
    }

    private function contents(VendorReturn $return): array
    {
        return $return->lines->map(fn (VendorReturnLine $line) => [
            'item_id' => null, 'product_id' => $line->product_id, 'name' => $line->product?->name, 'sku' => $line->product?->sku,
            'quantity' => $line->quantity, 'units_per_carton' => $line->product?->units_per_carton, 'weight_kg' => $line->product?->weight_kg,
            'length_cm' => $line->product?->length_cm, 'width_cm' => $line->product?->width_cm, 'height_cm' => $line->product?->height_cm,
        ])->all();
    }

    /** @return array<int, array{string, string}> */
    private function store(array $files, string $directory): array
    {
        $stored = [];
        foreach ($files as $file) {
            $path = UploadStorage::storePrivate($file, $directory, Str::uuid().'.'.($file->extension() ?: 'bin'));
            abort_unless($path, 500);
            $stored[] = [$path, Str::limit($file->getClientOriginalName() ?: basename($path), 180, '')];
        }

        return $stored;
    }

    private function discard(array $stored): void
    {
        foreach ($stored as [$path]) {
            UploadStorage::deletePrivate($path);
        }
    }

    public function vendorUsers(Vendor $vendor)
    {
        return User::where('is_active', true)->where(fn ($users) => $users->whereKey($vendor->user_id)
            ->orWhereIn('id', $vendor->members()->select('user_id')))->get();
    }
}
