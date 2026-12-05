<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CatalogueDecision extends Notification
{
    public function __construct(
        private readonly int $product,
        private readonly string $sku,
        private readonly string $event,
        private readonly ?string $reason,
        private readonly bool $vendor,
    ) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return [
            'product_id' => $this->product, 'sku' => $this->sku, 'event' => $this->event, 'reason' => $this->reason,
            'route' => $this->vendor ? 'vendor.catalogue.products' : 'admin.catalogue.approvals',
        ];
    }
}
