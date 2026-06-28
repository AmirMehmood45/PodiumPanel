<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

class ProcessDomainRenewals extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'domains:process-renewals';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process domain expirations, send alerts, and execute automatic renewals';

    /**
     * Execute the console command.
     */
    public function handle(\App\Services\DomainRegistrationService $domainService)
    {
        $this->info('Starting Domain Renewal Processing...');

        // Expiration Alerts (30, 15, 7 days)
        $alertDays = [30, 15, 7];
        
        foreach ($alertDays as $days) {
            $domainsToAlert = \App\Models\Domain::where('status', 'active')
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', now()->addDays($days)->toDateString())
                ->get();

            foreach ($domainsToAlert as $domain) {
                // In a real app, send an email to $domain->user
                $this->info("Sending {$days}-day expiration alert for {$domain->domain_name}");
                \Illuminate\Support\Facades\Log::info("Domain {$domain->domain_name} expires in {$days} days. Alert sent to {$domain->user->email}.");
            }
        }

        // Auto Renewals (Domains expiring in 7 days with auto_renew = true)
        $domainsToRenew = \App\Models\Domain::where('status', 'active')
            ->where('auto_renew', true)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', now()->addDays(7)->toDateString())
            ->get();

        foreach ($domainsToRenew as $domain) {
            $this->info("Attempting auto-renewal for {$domain->domain_name}");
            
            // In WHMCS, this would try to charge the user's card or deduct credits first.
            // For MVP, we will attempt the renewal via API.
            $success = $domainService->renewDomain($domain, 1);

            if ($success) {
                $this->info("Successfully auto-renewed {$domain->domain_name}");
            } else {
                $this->error("Failed to auto-renew {$domain->domain_name}");
            }
        }

        $this->info('Domain Renewal Processing Complete.');
    }
}
