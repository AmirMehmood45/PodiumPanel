<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

class SyncDomains extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'domains:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize all active and pending domains with the Domain Registrar API (Namecheap)';

    /**
     * Execute the console command.
     */
    public function handle(\App\Services\DomainRegistrationService $domainService)
    {
        $this->info('Starting Domain Synchronization...');

        $domains = \App\Models\Domain::whereIn('status', ['active', 'pending'])->lazyById(100);
        $synced = 0;

        foreach ($domains as $domain) {
            $this->line("Syncing {$domain->domain_name}...");
            try {
                $domainService->syncDomainInfo($domain);
                $synced++;
            } catch (\Exception $e) {
                $this->error("Failed to sync {$domain->domain_name}: " . $e->getMessage());
            }
        }

        $this->info("Domain Synchronization Complete. Synced {$synced} domains.");
    }
}
