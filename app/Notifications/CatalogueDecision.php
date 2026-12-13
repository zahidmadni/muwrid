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
        private readonly ?string $kind = null,
    ) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return [
            'product_id' => $this->product, 'sku' => $this->sku, 'event' => $this->event, 'reason' => $this->reason,
            'route' => $this->vendor ? 'admin.catalogue.products' : ($this->kind === 'update' ? 'admin.catalogue.changes' : 'admin.catalogue.approvals'),
            'kind' => $this->kind,
        ];
    }
}
