<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\Domain;
use App\Services\DomainRegistrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class RegisterPaidDomain implements ShouldQueue
{
    use InteractsWithQueue;

    protected $domainService;

    public function __construct(DomainRegistrationService $domainService)
    {
        $this->domainService = $domainService;
    }

    public function handle(InvoicePaid $event): void
    {
        $invoice = $event->invoice;

        foreach ($invoice->items as $item) {
            if (str_starts_with($item->description, 'Domain Registration - ')) {
                preg_match('/Domain Registration - (.*) \((\d+) Year/', $item->description, $matches);
                if (isset($matches[1])) {
                    $domainName = trim($matches[1]);
                    $years = (int)$matches[2];
                    
                    $domain = Domain::where('domain_name', $domainName)
                        ->where('user_id', $invoice->user_id)
                        ->first();
                        
                    if ($domain && $domain->status === 'pending') {
                        Log::info("Registering paid domain: {$domainName}");
                        $this->domainService->registerDomain($domain, $years);
                    }
                }
            }

            if (str_starts_with($item->description, 'Domain Renewal - ')) {
                preg_match('/Domain Renewal - (.*) \((\d+) Year/', $item->description, $matches);

                if (isset($matches[1])) {
                    $domainName = trim($matches[1]);
                    $years = (int) $matches[2];

                    $domain = Domain::where('domain_name', $domainName)
                        ->where('user_id', $invoice->user_id)
                        ->first();

                    if ($domain && $domain->status === 'active') {
                        Log::info("Renewing paid domain: {$domainName}");
                        $this->domainService->renewDomain($domain, $years);
                    }
                }
            }

            if (str_starts_with($item->description, 'Domain Transfer - ')) {
                preg_match('/Domain Transfer - (.*) \((\d+) Year/', $item->description, $matches);

                if (isset($matches[1])) {
                    $domainName = trim($matches[1]);
                    $years = (int) $matches[2];

                    $domain = Domain::where('domain_name', $domainName)
                        ->where('user_id', $invoice->user_id)
                        ->first();

                    if ($domain && $domain->status === 'pending_transfer' && $domain->transfer_status === 'awaiting_payment') {
                        Log::info("Submitting paid domain transfer: {$domainName}");
                        $this->domainService->transferDomain($domain, (string) $domain->transfer_auth_code, $years);
                    }
                }
            }
        }
    }
}
