<?php

namespace App\Console\Commands;

use App\Models\TldPricing;
use App\Services\DomainRegistrationService;
use Illuminate\Console\Command;

class SyncTldPricing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tld:sync-pricing';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch real-time TLD pricing from registrar and apply markup';

    /**
     * Execute the console command.
     */
    public function handle(DomainRegistrationService $domainService)
    {
        $this->info('Starting TLD Pricing Sync...');

        $markupPercentage = 20; // 20% markup
        $prices = $domainService->getRegistrarPricing();

        if (empty($prices)) {
            $this->error('Failed to fetch pricing or no pricing available.');
            return;
        }

        foreach ($prices as $tld => $pricing) {
            $extension = $this->normalizeExtension((string) $tld);

            if ($extension === '.') {
                continue;
            }

            $registerPrice = isset($pricing['register']) ? round($pricing['register'] * (1 + ($markupPercentage / 100)), 2) : null;
            $renewPrice = isset($pricing['renew']) ? round($pricing['renew'] * (1 + ($markupPercentage / 100)), 2) : null;
            $transferPrice = isset($pricing['transfer']) ? round($pricing['transfer'] * (1 + ($markupPercentage / 100)), 2) : null;

            if ($registerPrice !== null && $renewPrice !== null && $transferPrice !== null) {
                TldPricing::updateOrCreate(
                    ['extension' => $extension],
                    [
                        'register_price' => $registerPrice,
                        'renew_price' => $renewPrice,
                        'transfer_price' => $transferPrice,
                        'is_active' => true,
                    ]
                );
                $this->info("Updated pricing for {$extension}");
            }
        }

        $this->info('TLD Pricing Sync Complete.');
    }

    private function normalizeExtension(string $tld): string
    {
        return '.' . strtolower(ltrim(trim($tld), '.'));
    }
}
