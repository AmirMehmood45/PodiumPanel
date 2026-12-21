<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DunningPaymentRetryService;

class RetryFailedPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:retry-failed-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry capturing pending/overdue invoice payments at 3, 5, and 7 days before marking for suspension.';

    /**
     * Execute the console command.
     */
    public function handle(DunningPaymentRetryService $dunningService)
    {
        $this->info('Starting Dunning Payment Retries...');

        $dunningService->processRetries();

        $this->info('Dunning Payment Retries Complete.');
    }
}
