<?php

namespace App\Services;

use App\Models\PickupEvent;
use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\User;
use App\Notifications\PickupUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** What the assigned courier can do to a pickup (doc section 8.3). */
class CourierPickupActions
{
    public const PROBLEMS = ['no_show', 'wrong_address', 'goods_not_ready', 'vehicle_breakdown', 'other'];

    public const REJECT_REASONS = ['too_far', 'no_capacity', 'vehicle_breakdown', 'unavailable', 'other'];

    /** Events the operations team is told about. */
    private const NOTIFY = ['rejected', 'exception', 'reassign_requested', 'picked_up', 'delivered'];

    public function accept(int $id, User $courier): PickupTask
    {
        return $this->act($id, $courier, ['assigned'], 'accepted', 'accepted');
    }

    public function reject(int $id, User $courier, string $reason, ?string $note): PickupTask
    {
        return $this->act($id, $courier, ['assigned'], 'rejected', 'unassigned', ['reason' => $reason, 'note' => $note],
            ['courier_id' => null, 'assigned_at' => null, 'assigned_by' => null, 'reassign_requested_at' => null]);
    }

    public function pickedUp(int $id, User $courier, UploadedFile $photo, ?string $note): PickupTask
    {
        return $this->act($id, $courier, ['accepted'], 'picked_up', 'picked_up', ['note' => $note], ['picked_up_at' => now()], $photo,
            function (PickupTask $pickup) use ($courier) {
                app(VendorReturns::class)->onPickup($pickup, 'picked_up', $courier);
                app(OutboundFulfilment::class)->onDelivery($pickup, 'picked_up', $courier);
            });
    }

    /** $receiver: who took the goods; required for customer deliveries (proof of delivery). */
    public function delivered(int $id, User $courier, UploadedFile $photo, ?string $note, ?string $receiver = null): PickupTask
    {
        return $this->act($id, $courier, ['picked_up'], 'delivered', 'delivered', ['note' => $note], ['delivered_at' => now()], $photo,
            function (PickupTask $pickup) use ($courier, $receiver) {
                if ($pickup->isDelivery()) {
                    $pickup->receiver_name = $receiver ? trim($receiver) : null;
                }
                $this->receive($pickup);
                app(VendorReturns::class)->onPickup($pickup, 'delivered', $courier);
                app(OutboundFulfilment::class)->onDelivery($pickup, 'delivered', $courier);
            });
    }

    public function problem(int $id, User $courier, string $reason, ?string $note, ?UploadedFile $photo): PickupTask
    {
        return $this->act($id, $courier, ['assigned', 'accepted', 'picked_up'], 'exception', 'exception',
            ['reason' => $reason, 'note' => $note], ['exception_reason' => $reason], $photo);
    }

    public function requestReassignment(int $id, User $courier, string $note): PickupTask
    {
        return $this->act($id, $courier, ['assigned', 'accepted'], 'reassign_requested', null, ['note' => $note],
            ['reassign_requested_at' => now()], null, fn (PickupTask $pickup) => abort_if($pickup->getOriginal('reassign_requested_at'), 409));
    }

    /**
     * Lock the pickup, check the courier and the transition, apply it and log the event.
     *
     * @param  array<int, string>  $from
     */
    private function act(int $id, User $courier, array $from, string $type, ?string $to, array $event = [], array $changes = [],
        ?UploadedFile $photo = null, ?callable $after = null): PickupTask
    {
        $path = $photo ? UploadStorage::storePrivate($photo, 'pickup-proof/'.$id) : null;
        abort_if($photo && ! $path, 500);

        try {
            [$pickup, $logged] = DB::transaction(function () use ($id, $courier, $from, $type, $to, $event, $changes, $path, $after) {
                $pickup = PickupTask::lockForUpdate()->findOrFail($id);
                abort_unless($pickup->courier_id === $courier->id && $this->collects($courier), 403);
                abort_unless(in_array($pickup->status, $from, true), 409);
                $status = $pickup->status;
                $pickup->fill([...$changes, ...($to ? ['status' => $to] : [])]);
                if ($after) {
                    $after($pickup);
                }
                $pickup->save();
                $logged = $pickup->events()->create([
                    'user_id' => $courier->id, 'type' => $type, 'from_status' => $status, 'to_status' => $pickup->status,
                    'reason' => $event['reason'] ?? null, 'note' => ($event['note'] ?? null) ?: null, 'photo_path' => $path,
                ]);

                return [$pickup, $logged];
            }, 3);
        } catch (\Throwable $exception) {
            if ($path) {
                UploadStorage::deletePrivate($path);
            }
            throw $exception;
        }

        if (in_array($type, self::NOTIFY, true)) {
            Notification::send(self::admins(), new PickupUpdate($pickup, $type, $logged->reason));
        }

        return $pickup;
    }

    /**
     * When the last open pickup of a fully prepared procurement reaches the warehouse it is
     * 'delivered'; warehouse receiving (WarehouseReceiving) later moves it to 'received'.
     */
    private function receive(PickupTask $pickup): void
    {
        $task = Procurement::lockForUpdate()->find($pickup->procurement_id);
        if (! $task || $task->fulfillment_status !== 'ready_for_pickup') {
            return;
        }
        $open = $task->pickups()->whereKeyNot($pickup->id)->whereNotIn('status', ['delivered', 'cancelled'])->exists();
        if (! $open) {
            $task->update(['fulfillment_status' => 'delivered']);
        }
    }

    public function collects(User $user): bool
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        try {
            return $user->can('pickups.collect');
        } finally {
            setPermissionsTeamId($previous);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /** Same recipients as PickupWorkflow::ready. */
    public static function admins()
    {
        return User::where('is_active', true)->whereHas('platformRoles', fn ($role) => $role->where(function ($query) {
            $query->where('roles.name', PlatformAccess::ROLE)->orWhereHas('permissions', fn ($p) => $p->where('name', 'admin.orders'));
        }))->get();
    }
}
