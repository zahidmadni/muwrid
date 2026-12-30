<?php

namespace App\Notifications;

use App\Models\Procurement;
use Illuminate\Notifications\Notification;

class ProcurementUpdate extends Notification
{
    /** @param string $event cancelled|proposal|comment|approved|rejected|assigned|order_changed */
    public function __construct(private Procurement $task, private string $event) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return [
            'procurement_id' => $this->task->id,
            'order_id' => $this->task->order_id,
            'title' => $this->task->order->number,
            'vendor' => $this->task->vendor->name_en,
            'vendor_ar' => $this->task->vendor->name_ar,
            'event' => $this->event,
        ];
    }
}
