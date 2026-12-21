<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Services\ClientServiceChangeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessPaidServiceChange implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(private readonly ClientServiceChangeService $serviceChanges)
    {
    }

    public function handle(InvoicePaid $event): void
    {
        $this->serviceChanges->processPaidInvoice($event->invoice);
    }
}
