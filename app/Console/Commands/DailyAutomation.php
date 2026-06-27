<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Services\ProvisioningService;
use Carbon\Carbon;

class DailyAutomation extends Command
{
    protected $signature = 'whmcs:daily';
    protected $description = 'Runs the WHMCS daily automation tasks (Invoices, Suspensions, Terminations)';

    public function handle(ProvisioningService $provisioning)
    {
        $this->info('Starting Daily Automation...');

        // 1. Auto-Suspend Services 7 days overdue
        $suspendDate = Carbon::now()->subDays(7)->toDateString();
        $overdueToSuspend = ClientService::where('status', 'active')
            ->whereDate('next_due_date', '<=', $suspendDate)
            ->get();

        foreach ($overdueToSuspend as $service) {
            try {
                if (!$provisioning->suspendAccount($service)) {
                    $this->error("Failed to suspend Service #{$service->id}: provisioning service returned false");
                    continue;
                }

                $service->update(['status' => 'suspended']);
                $this->logAction($service->user_id, "Auto-Suspended Service #{$service->id} (Overdue)");
                $this->info("Suspended Service #{$service->id}");
            } catch (\Exception $e) {
                $this->error("Failed to suspend Service #{$service->id}: " . $e->getMessage());
            }
        }

        // 2. Auto-Terminate Services 30 days overdue
        $terminateDate = Carbon::now()->subDays(30)->toDateString();
        $overdueToTerminate = ClientService::where('status', 'suspended')
            ->whereDate('next_due_date', '<=', $terminateDate)
            ->get();

        foreach ($overdueToTerminate as $service) {
            try {
                if (!$provisioning->terminateAccount($service)) {
                    $this->error("Failed to terminate Service #{$service->id}: provisioning service returned false");
                    continue;
                }

                $service->update(['status' => 'terminated']);
                $this->logAction($service->user_id, "Auto-Terminated Service #{$service->id} (Overdue 30 Days)");
                $this->info("Terminated Service #{$service->id}");
            } catch (\Exception $e) {
                $this->error("Failed to terminate Service #{$service->id}: " . $e->getMessage());
            }
        }

        // 2.5 Auto-Capture Due Invoices using stored tokens (Payment Gateways)
        $dueInvoices = Invoice::where('status', 'unpaid')
            ->whereDate('due_date', '<=', Carbon::now()->toDateString())
            ->whereHas('user', function($q) {
                $q->whereNotNull('stripe_id');
            })->get();

        foreach ($dueInvoices as $invoice) {
            try {
                // Mock Stripe auto-capture
                $invoice->update(['status' => 'paid']);
                \App\Models\Transaction::create([
                    'invoice_id' => $invoice->id,
                    'transaction_id' => 'txn_auto_' . \Illuminate\Support\Str::random(12),
                    'gateway' => 'stripe',
                    'amount' => $invoice->total,
                    'status' => 'success'
                ]);
                $this->logAction($invoice->user_id, "Auto-Captured Payment for Invoice #{$invoice->id}");
                $this->info("Auto-Captured Payment for Invoice #{$invoice->id}");
            } catch (\Exception $e) {
                $this->error("Failed to auto-capture Invoice #{$invoice->id}: " . $e->getMessage());
            }
        }

        // 3. Generate new Invoices 14 days before due date
        $invoiceGenDate = Carbon::now()->addDays(14)->toDateString();

        $servicesNeedingInvoices = ClientService::whereIn('status', ['active', 'suspended'])
            ->whereDate('next_due_date', '<=', $invoiceGenDate)
            ->whereDoesntHave('order.invoices', function($query) use ($invoiceGenDate) {
                $query->where('status', 'unpaid');
            })
            ->get();

        foreach ($servicesNeedingInvoices as $service) {
            // Check if there is an unpaid invoice for this period
            // Simplified: we create a new invoice for the recurring amount
            if ($service->recurring_amount > 0) {
                $invoice = Invoice::create([
                    'order_id' => $service->order_id,
                    'user_id' => $service->user_id,
                    'amount' => $service->recurring_amount,
                    'status' => 'unpaid',
                    'due_date' => $service->next_due_date,
                    'tax' => 0,
                    'total' => $service->recurring_amount,
                ]);
                $this->logAction($service->user_id, "Auto-Generated Invoice #{$invoice->id} for Service #{$service->id}");
                $this->info("Generated Invoice #{$invoice->id} for Service #{$service->id}");
            }
        }

        // 4. Process End of Billing Period Cancellations
        $pendingEndBillingCancellations = \App\Models\Cancellation::where('status', 'pending')
            ->where('type', 'end_of_billing_period')
            ->whereHas('clientService', function($q) {
                $q->whereDate('next_due_date', '<=', Carbon::now()->toDateString());
            })->get();

        foreach ($pendingEndBillingCancellations as $cancellation) {
            try {
                $service = $cancellation->clientService;
                if (!$provisioning->terminateAccount($service)) {
                    $this->error("Failed to process cancellation for Service #{$service->id}: provisioning service returned false");
                    continue;
                }

                $cancellation->update(['status' => 'completed']);
                $service->update(['status' => 'terminated']);
                $this->logAction($service->user_id, "Auto-Terminated Service #{$service->id} (End of Billing Cancellation)");
                $this->info("Processed End of Billing Cancellation for Service #{$service->id}");
            } catch (\Exception $e) {
                $this->error("Failed to process cancellation for Service #{$cancellation->clientService->id}");
            }
        }

        $this->info('Daily Automation Complete!');
    }

    private function logAction($userId, $action)
    {
        ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => '127.0.0.1', // System action
        ]);
    }
}
