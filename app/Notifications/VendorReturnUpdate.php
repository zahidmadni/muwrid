<?php

namespace App\Notifications;

use App\Models\VendorReturn;
use Illuminate\Notifications\Notification;

/** A vendor return moved: sent to the vendor, answered, shipped back, or a replacement is due. */
class VendorReturnUpdate extends Notification
{
    public function __construct(private VendorReturn $return, private string $event) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return ['vendor_return_id' => $this->return->id, 'title' => $this->return->number, 'event' => $this->event,
            'vendor' => $this->return->vendor?->name_en, 'vendor_ar' => $this->return->vendor?->name_ar];
    }
}
