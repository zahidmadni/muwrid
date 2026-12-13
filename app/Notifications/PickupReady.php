<?php

namespace App\Notifications;

use App\Models\PickupTask;
use Illuminate\Notifications\Notification;

class PickupReady extends Notification
{
    public function __construct(private PickupTask $pickup) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return ['pickup_id' => $this->pickup->id, 'title' => $this->pickup->number, 'event' => 'ready_for_pickup'];
    }
}
