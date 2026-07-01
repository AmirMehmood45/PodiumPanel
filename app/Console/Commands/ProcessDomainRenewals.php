<?php

namespace App\Console\Commands;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\TldPricing;
use App\Services\BillingService;
use App\Services\NotificationService;
use Illuminate\Support\Carbon;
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
    public function handle(BillingService $billing, NotificationService $notifications)
    {
        $this->info('Starting Domain Renewal Processing...');

        // Expiration Alerts (30, 15, 7 days)
        $alertDays = [30, 15, 7];
        
        foreach ($alertDays as $days) {
            $domainsToAlert = Domain::where('status', 'active')
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', now()->addDays($days)->toDateString())
                ->with('user')
                ->lazyById(100);

            foreach ($domainsToAlert as $domain) {
                $notifications->sendDomainExpiryAlert($domain, $days);
                $this->info("Sending {$days}-day expiration alert for {$domain->domain_name}");
            }
        }

        // Generate renewal invoices for domains expiring in 7 days with auto_renew = true.
        $domainsToRenew = Domain::where('status', 'active')
            ->where('auto_renew', true)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', now()->addDays(7)->toDateString())
            ->with('user')
            ->lazyById(100);

        foreach ($domainsToRenew as $domain) {
            if ($this->hasOpenRenewalInvoice($domain)) {
                $this->info("Renewal invoice already exists for {$domain->domain_name}");
                continue;
            }

            $invoice = $billing->createInvoiceForItems($domain->user, [[
                'description' => $this->renewalItemDescription($domain, 1),
                'amount' => $this->renewalAmount($domain),
            ]], [
                'currency' => Setting::where('key', 'currency_code')->value('value') ?? 'USD',
                'due_date' => Carbon::now(),
            ]);

            $notifications->sendInvoiceGenerated($invoice);

            $this->info("Generated renewal invoice #{$invoice->id} for {$domain->domain_name}");
        }

        $this->info('Domain Renewal Processing Complete.');
    }

    private function hasOpenRenewalInvoice(Domain $domain): bool
    {
        return Invoice::where('user_id', $domain->user_id)
            ->where('status', 'unpaid')
            ->whereHas('items', function ($query) use ($domain): void {
                $query->where('description', $this->renewalItemDescription($domain, 1));
            })
            ->exists();
    }

    private function renewalItemDescription(Domain $domain, int $years): string
    {
        return "Domain Renewal - {$domain->domain_name} ({$years} Year/s)";
    }

    private function renewalAmount(Domain $domain): float
    {
        if ((float) $domain->recurring_amount > 0) {
            return (float) $domain->recurring_amount;
        }

        $extension = '.' . pathinfo($domain->domain_name, PATHINFO_EXTENSION);

        return (float) (TldPricing::where('extension', $extension)->where('is_active', true)->value('renew_price') ?? 15.00);
    }
}
