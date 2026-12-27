<?php

namespace App\Jobs;

use App\Models\ProductImportBatch;
use App\Models\User;
use App\Notifications\CatalogueImportFinished;
use App\Services\ProductCatalogue\CatalogueImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RunCatalogueImport implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public int $timeout = 70;

    public function __construct(public int $batch, public string $phase)
    {
        $this->onQueue('catalogue');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('catalogue-import:'.$this->batch))->shared()->releaseAfter(15)->expireAfter(85)];
    }

    public function handle(CatalogueImport $imports): void
    {
        if (! app()->runningInConsole()) {
            set_time_limit(600);
        }
        $batch = ProductImportBatch::findOrFail($this->batch);
        if ($this->phase === 'validate' && in_array($batch->status, ['uploaded', 'validating'], true)) {
            $imports->validateFile($batch);
        } elseif ($this->phase === 'process' && in_array($batch->status, ['queued', 'processing'], true)) {
            do {
                $imports->process($batch);
                $batch->refresh();
            } while ($batch->status === 'processing');
            $this->notifyUploader($batch);
        }
    }

    public function failed(): void
    {
        $updated = ProductImportBatch::whereKey($this->batch)->whereIn('status', ['uploaded', 'validating', 'queued', 'processing'])
            ->update(['status' => 'failed', 'processing_error' => __('product-workflow.import_failed'), 'finished_at' => now()]);
        if ($updated) {
            $this->notifyUploader(ProductImportBatch::findOrFail($this->batch));
        }
    }

    private function notifyUploader(ProductImportBatch $batch): void
    {
        try {
            User::find($batch->uploaded_by)?->notify(new CatalogueImportFinished($batch));
        } catch (\Throwable $error) {
            report($error);
        }

    }
}
