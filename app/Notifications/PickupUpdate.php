<?php

namespace App\Notifications;

use App\Models\PickupTask;
use Illuminate\Notifications\Notification;

/** A courier changed a pickup in a way the operations team should see. */
class PickupUpdate extends Notification
{
    public function __construct(private PickupTask $pickup, private string $event, private ?string $reason = null) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return ['pickup_id' => $this->pickup->id, 'title' => $this->pickup->number, 'event' => $this->event,
            'pickup_reason' => $this->reason];
    }
}
