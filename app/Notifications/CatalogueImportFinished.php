<?php

namespace App\Notifications;

use App\Models\ProductImportBatch;
use Illuminate\Notifications\Notification;

class CatalogueImportFinished extends Notification
{
    public function __construct(private readonly ProductImportBatch $batch) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        return [
            'import_id' => $this->batch->id,
            'event' => $this->batch->status,
            'sku' => $this->batch->filename,
            'route' => $this->batch->vendor_id ? 'vendor.catalogue.imports.index' : 'admin.catalogue.imports.index',
            'successful' => $this->batch->successful,
            'failed' => $this->batch->failed,
        ];
    }
}
