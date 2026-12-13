<?php

namespace App\Jobs;

use App\Services\ProcurementReminders;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendProcurementNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $procurementId) {}

    public function handle(ProcurementReminders $service): void
    {
        $service->process($this->procurementId);
    }
}
