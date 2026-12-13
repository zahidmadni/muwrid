<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\OrderItem;
use App\Models\Procurement;
use App\Models\ProcurementChange;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\ProcurementUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Vendor responses to a procurement request (cancel, propose changes, comment)
 * and the admin side (review proposals, reassign sourcing).
 */
class ProcurementActions
{
    /** Order statuses where the vendor can still respond. */
    private const OPEN_ORDER = ['pending', 'approved', 'processing'];

    public static function vendorCanAct(Procurement $task): bool
    {
        return ! $task->cancelled_at && $task->reason !== 'reassigned'
            && in_array($task->order->status, self::OPEN_ORDER, true)
            && ! $task->pickups()->exists();
    }

    public function cancel(Procurement $task, array $data, User $actor): void
    {
        DB::transaction(function () use ($task, $data, $actor) {
            $task = Procurement::lockForUpdate()->findOrFail($task->id);
            abort_unless(self::vendorCanAct($task), 409);
            $task->stop('cancelled', $actor->id);
            $task->update([
                'reason' => 'cancelled', 'cancel_reason' => $data['reason'], 'cancel_note' => $data['note'] ?? null,
                'cancelled_at' => now(), 'cancelled_by' => $actor->id,
            ]);
            $task->changes()->where('status', 'pending')->update(['status' => 'withdrawn']);
            AdminAction::record('procurement.cancelled', $task->order, $task->order->number,
                ['vendor_id' => $task->vendor_id, 'reason' => $data['reason'], 'note' => $data['note'] ?? null]);
            Notification::send($this->admins(), new ProcurementUpdate($task, 'cancelled'));
        });
    }

    /**
     * @param  array{quantities?: array<int,int|null>, costs?: array<int,string|null>, ready_on?: ?string, note?: ?string}  $data
     */
    public function propose(Procurement $task, Vendor $vendor, array $data, User $actor): int
    {
        return DB::transaction(function () use ($task, $vendor, $data, $actor) {
            $task = Procurement::lockForUpdate()->findOrFail($task->id);
            abort_unless(self::vendorCanAct($task), 409);
            $items = OrderItem::forVendor($vendor)->where('order_id', $task->order_id)->get()->keyBy('id');
            $proposals = [];
            foreach ($data['quantities'] ?? [] as $id => $quantity) {
                if ($quantity === null || $quantity === '' || ! isset($items[$id])) {
                    continue;
                }
                $current = $items[$id]->requestedQuantity();
                if ((int) $quantity !== $current) {
                    $proposals[] = ['order_item_id' => $id, 'field' => 'quantity', 'original' => (string) $current, 'proposed' => (string) (int) $quantity];
                }
            }
            foreach ($data['costs'] ?? [] as $id => $cost) {
                if ($cost === null || $cost === '' || ! isset($items[$id])) {
                    continue;
                }
                $halalas = (int) round(((float) $cost) * 100);
                $current = $items[$id]->vendor_cost;
                if ($halalas !== $current) {
                    $proposals[] = ['order_item_id' => $id, 'field' => 'vendor_cost', 'original' => $current === null ? null : (string) $current, 'proposed' => (string) $halalas];
                }
            }
            if (! empty($data['ready_on']) && $data['ready_on'] !== $task->expected_ready_on?->toDateString()) {
                $proposals[] = ['order_item_id' => null, 'field' => 'ready_on', 'original' => $task->expected_ready_on?->toDateString(), 'proposed' => $data['ready_on']];
            }
            if (! $proposals) {
                throw ValidationException::withMessages(['proposal' => __('procurement-actions.nothing_changed')]);
            }
            $auto = 0;
            foreach ($proposals as $proposal) {
                // A newer proposal for the same value replaces the one still waiting.
                $task->changes()->where('status', 'pending')->where('field', $proposal['field'])
                    ->where('order_item_id', $proposal['order_item_id'])->update(['status' => 'withdrawn']);
                $change = $task->changes()->create($proposal + ['note' => $data['note'] ?? null, 'proposed_by' => $actor->id]);
                if ($this->withinAutoThreshold($change) && $this->tryQuantity($task, $change)) {
                    $change->update(['status' => 'approved', 'auto_approved' => true, 'reviewed_by' => null, 'reviewed_at' => now(),
                        'review_note' => __('procurement-actions.auto_approved_note')]);
                    AdminAction::record('procurement.change_auto_approved', $task->order, $task->order->number,
                        ['vendor_id' => $task->vendor_id, 'field' => 'quantity', 'original' => $change->original, 'proposed' => $change->proposed]);
                    $auto++;
                }
            }
            $task->stop('acknowledged', $actor->id);
            AdminAction::record('procurement.change_proposed', $task->order, $task->order->number,
                ['vendor_id' => $task->vendor_id, 'changes' => $proposals]);
            Notification::send($this->admins(), new ProcurementUpdate($task, $auto === count($proposals) ? 'auto_approved' : 'proposal'));
            if ($auto) {
                Notification::send($this->vendorUsers($task->vendor), new ProcurementUpdate($task, 'approved'));
            }

            return count($proposals);
        });
    }

    public function review(ProcurementChange $change, string $decision, ?string $note, User $actor): void
    {
        DB::transaction(function () use ($change, $decision, $note, $actor) {
            $change = ProcurementChange::lockForUpdate()->findOrFail($change->id);
            abort_unless($change->status === 'pending', 409);
            $task = Procurement::lockForUpdate()->findOrFail($change->procurement_id);
            if ($decision === 'approved') {
                match ($change->field) {
                    'quantity' => $this->applyQuantity($task, $change),
                    'vendor_cost' => $change->item->update(['vendor_cost' => (int) $change->proposed]),
                    'ready_on' => $task->update(['expected_ready_on' => $change->proposed]),
                };
            }
            $change->update(['status' => $decision, 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note]);
            AdminAction::record('procurement.change_'.$decision, $task->order, $task->order->number,
                ['vendor_id' => $task->vendor_id, 'field' => $change->field, 'original' => $change->original, 'proposed' => $change->proposed, 'note' => $note]);
            Notification::send($this->vendorUsers($task->vendor), new ProcurementUpdate($task, $decision));
        });
    }

    /** Quantity decreases within the configured percent (and unit cap) of the requested quantity skip admin review. */
    private function withinAutoThreshold(ProcurementChange $change): bool
    {
        $settings = app(ProcurementReminders::class)->settings();
        if ($change->field !== 'quantity' || ! ($settings->qty_auto_approve ?? false)) {
            return false;
        }
        $current = (int) $change->original;
        $drop = $current - (int) $change->proposed;
        if ($current <= 0 || $drop <= 0) {
            return false;
        }

        return $drop * 100 <= $current * (int) $settings->qty_auto_max_percent
            && (! (int) $settings->qty_auto_max_units || $drop <= (int) $settings->qty_auto_max_units);
    }

    /** Apply a quantity change, or leave it for an admin when it no longer fits (e.g. below what was already picked up). */
    private function tryQuantity(Procurement $task, ProcurementChange $change): bool
    {
        try {
            $this->applyQuantity($task, $change);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    private function applyQuantity(Procurement $task, ProcurementChange $change): void
    {
        $item = OrderItem::lockForUpdate()->findOrFail($change->order_item_id);
        $proposed = (int) $change->proposed;
        $picked = 0;
        foreach ($task->pickups as $pickup) {
            foreach ($pickup->contents as $line) {
                $picked += $line['item_id'] === $item->id ? $line['quantity'] : 0;
            }
        }
        if ($proposed < $picked || $proposed > $item->vendorShare()) {
            throw ValidationException::withMessages(['decision' => __('procurement-actions.quantity_out_of_range', ['max' => $item->vendorShare()])]);
        }
        $item->update(['procurement_quantity' => $proposed === $item->vendorShare() ? null : $proposed]);
    }

    public function reassign(Procurement $task, Vendor $to, User $actor): void
    {
        DB::transaction(function () use ($task, $to, $actor) {
            $task = Procurement::lockForUpdate()->findOrFail($task->id);
            $order = $task->order;
            abort_if($to->id === $task->vendor_id || $task->pickups()->exists() || $task->reason === 'reassigned', 409);
            abort_unless(in_array($order->status, self::OPEN_ORDER, true), 409);
            $existing = Procurement::where('order_id', $order->id)->where('vendor_id', $to->id)->first();
            if ($existing?->cancelled_at) {
                throw ValidationException::withMessages(['vendor_id' => __('procurement-actions.vendor_cancelled_before')]);
            }
            $items = OrderItem::forVendor($task->vendor)->where('order_id', $order->id)->lockForUpdate()->get();
            abort_if($items->isEmpty(), 409);
            foreach ($items as $item) {
                // The new vendor quotes its own cost; the agreed quantity starts again from the customer's order.
                $item->update(['vendor_id' => $to->id, 'vendor_cost' => null, 'procurement_quantity' => null]);
            }
            $task->stop('reassigned', $actor->id);
            if ($task->reason !== 'cancelled') {
                $task->update(['reason' => 'reassigned']);
            }
            $task->changes()->where('status', 'pending')->update(['status' => 'withdrawn']);
            $new = app(ProcurementReminders::class)->open($order, $to)
                ?? Procurement::where('order_id', $order->id)->where('vendor_id', $to->id)->first();
            AdminAction::record('procurement.reassigned', $order, $order->number,
                ['from' => $task->vendor_id, 'to' => $to->id, 'items' => $items->pluck('id')->all()]);
            Notification::send($this->vendorUsers($to), new ProcurementUpdate($new, 'assigned'));
        });
    }

    public function comment(Procurement $task, string $side, ?string $body, ?UploadedFile $file, User $actor): void
    {
        $path = $file ? UploadStorage::storePrivate($file, 'procurement-files/'.$task->id) : null;
        abort_if($file && ! $path, 500);
        DB::transaction(function () use ($task, $side, $body, $file, $path, $actor) {
            $task->comments()->create([
                'user_id' => $actor->id, 'side' => $side, 'body' => $body,
                'file_path' => $path ?: null, 'file_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 200) : null,
            ]);
            if ($side === 'vendor') {
                $task->stop('acknowledged', $actor->id);
            }
            $recipients = $side === 'vendor' ? $this->admins() : $this->vendorUsers($task->vendor);
            Notification::send($recipients, new ProcurementUpdate($task, 'comment'));
        });
    }

    private function admins()
    {
        return User::where('is_active', true)->whereHas('platformRoles', fn ($role) => $role->where(function ($query) {
            $query->where('roles.name', PlatformAccess::ROLE)->orWhereHas('permissions', fn ($p) => $p->where('name', 'admin.orders'));
        }))->get();
    }

    private function vendorUsers(Vendor $vendor)
    {
        return User::where('is_active', true)->where(fn ($users) => $users->whereKey($vendor->user_id)
            ->orWhereIn('id', $vendor->members()->select('user_id')))->get();
    }
}
