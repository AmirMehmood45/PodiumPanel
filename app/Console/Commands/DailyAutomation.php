<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Services\ProvisioningService;
use App\Services\BillingService;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ModuleActionService;
use App\Services\StripeStoredPaymentService;
use Carbon\Carbon;

class DailyAutomation extends Command
{
    protected $signature = 'whmcs:daily {--dry-run : Show work that would be performed without changing data or calling provisioning}';
    protected $description = 'Runs the WHMCS daily automation tasks (Invoices, Suspensions, Terminations)';

    public function handle(
        ProvisioningService $provisioning,
        NotificationService $notifications,
        BillingService $billing,
        StripeStoredPaymentService $stripePayments,
        InvoicePaymentCompletionService $payments,
        ModuleActionService $moduleActions,
    ) {
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Starting Daily Automation...');

        // 1. Auto-Suspend Services 7 days overdue
        $suspendDate = Carbon::now()->subDays(7)->toDateString();
        $overdueToSuspend = ClientService::where('status', 'active')
            ->whereDate('next_due_date', '<=', $suspendDate)
            ->lazyById(100);

        foreach ($overdueToSuspend as $service) {
            try {
                if ($dryRun) {
                    $this->info("[Dry Run] Would suspend Service #{$service->id}");
                    continue;
                }

                if (!$provisioning->suspendAccount($service)) {
                    $error = 'Provisioning service returned false';
                    $moduleActions->recordFailure($service, 'suspend', $error, null, 'daily-automation', [
                        'reason' => 'Overdue service suspension',
                    ]);
                    $this->error("Failed to suspend Service #{$service->id}: {$error}");
                    continue;
                }

                $service->update(['status' => 'suspended']);
                $moduleActions->markCompleted($service, 'suspend');
                $this->logAction($service->user_id, "Auto-Suspended Service #{$service->id} (Overdue)");
                $notifications->sendServiceSuspended($service);
                $this->info("Suspended Service #{$service->id}");
            } catch (\Exception $e) {
                $moduleActions->recordFailure($service, 'suspend', $e->getMessage(), null, 'daily-automation', [
                    'reason' => 'Overdue service suspension',
                ]);
                $this->error("Failed to suspend Service #{$service->id}: " . $e->getMessage());
            }
        }

        // 2. Auto-Terminate Services 30 days overdue
        $terminateDate = Carbon::now()->subDays(30)->toDateString();
        $overdueToTerminate = ClientService::where('status', 'suspended')
            ->whereDate('next_due_date', '<=', $terminateDate)
            ->lazyById(100);

        foreach ($overdueToTerminate as $service) {
            try {
                if ($dryRun) {
                    $this->info("[Dry Run] Would terminate Service #{$service->id}");
                    continue;
                }

                if (!$provisioning->terminateAccount($service)) {
                    $error = 'Provisioning service returned false';
                    $moduleActions->recordFailure($service, 'terminate', $error, null, 'daily-automation', [
                        'reason' => 'Overdue service termination',
                    ]);
                    $this->error("Failed to terminate Service #{$service->id}: {$error}");
                    continue;
                }

                $service->update(['status' => 'terminated']);
                $moduleActions->markCompleted($service, 'terminate');
                $this->logAction($service->user_id, "Auto-Terminated Service #{$service->id} (Overdue 30 Days)");
                $this->info("Terminated Service #{$service->id}");
            } catch (\Exception $e) {
                $moduleActions->recordFailure($service, 'terminate', $e->getMessage(), null, 'daily-automation', [
                    'reason' => 'Overdue service termination',
                ]);
                $this->error("Failed to terminate Service #{$service->id}: " . $e->getMessage());
            }
        }

        // 2.5 Auto-Capture Due Invoices using stored tokens (Payment Gateways)
        $dueInvoices = Invoice::where('status', 'unpaid')
            ->whereDate('due_date', '<=', Carbon::now()->toDateString())
            ->whereHas('user', function($q) {
                $q->whereHas('paymentMethods', function ($query) {
                    $query->where('gateway', 'stripe')
                        ->whereNotNull('token');
                });
            })
            ->with(['user.paymentMethods' => function ($query) {
                $query->where('gateway', 'stripe')
                    ->whereNotNull('token')
                    ->orderByDesc('is_default')
                    ->orderBy('id');
            }])
            ->lazyById(100);

        foreach ($dueInvoices as $invoice) {
            try {
                if ($dryRun) {
                    $this->info("[Dry Run] Would auto-capture payment for Invoice #{$invoice->id}");
                    continue;
                }

                $paymentMethod = $invoice->user->paymentMethods->first();

                if (!$paymentMethod) {
                    continue;
                }

                $stripeSecret = Setting::where('key', 'stripe_secret')->value('value') ?: config('services.stripe.secret');

                $charge = $stripePayments->chargeInvoice($invoice, $paymentMethod, $stripeSecret);

                if (!$charge->successful || !$charge->transactionId) {
                    $this->error("Failed to auto-capture Invoice #{$invoice->id}: " . ($charge->failureMessage ?? 'Stripe charge failed'));
                    continue;
                }

                $completed = $payments->recordVerifiedPayment(
                    $invoice,
                    'stripe',
                    $charge->transactionId,
                    $charge->amount,
                    $charge->currency,
                );

                if (!$completed) {
                    $this->error("Failed to auto-capture Invoice #{$invoice->id}: verified payment completion was rejected");
                    continue;
                }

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
            ->whereDoesntHave('user.invoices', function($query) {
                $query->where('status', 'unpaid')
                    ->whereHas('items', function ($query) {
                        $query->whereColumn('invoice_items.related_service_id', 'client_services.id');
                    });
            })
            ->with(['product'])
            ->lazyById(100);

        foreach ($servicesNeedingInvoices as $service) {
            // Check if there is an unpaid invoice for this period
            // Simplified: we create a new invoice for the recurring amount
            if ($service->recurring_amount > 0) {
                if ($dryRun) {
                    $this->info("[Dry Run] Would generate invoice for Service #{$service->id}");
                    continue;
                }

                $couponCode = null;
                if ($service->order && $service->order->coupon_code) {
                    // Check if it's a recurring coupon
                    $coupon = \App\Models\Coupon::where('code', $service->order->coupon_code)->first();
                    // Assuming for now that any coupon on the order applies to the recurring invoice if it's not a one-time coupon
                    // Or we could check if the coupon is strictly recurring vs one-time. Let's assume apply_once is false for recurring.
                    if ($coupon && !$coupon->apply_once) {
                        $couponCode = $coupon->code;
                    }
                }

                $invoice = $billing->createInvoiceForItems($service->user, [[
                    'description' => $this->invoiceItemDescription($service),
                    'amount' => $service->recurring_amount,
                    'related_service_id' => $service->id,
                    'product_id' => $service->product_id,
                ]], [
                    'currency' => Setting::where('key', 'currency_code')->value('value') ?? 'USD',
                    'due_date' => $service->next_due_date,
                ], $couponCode);
                $this->logAction($service->user_id, "Auto-Generated Invoice #{$invoice->id} for Service #{$service->id}");
                $notifications->sendInvoiceGenerated($invoice);
                $this->info("Generated Invoice #{$invoice->id} for Service #{$service->id}");
            }
        }

        // 4. Process End of Billing Period Cancellations
        $pendingEndBillingCancellations = \App\Models\Cancellation::where('status', 'pending')
            ->where('type', 'end_of_billing_period')
            ->whereHas('clientService', function($q) {
                $q->whereDate('next_due_date', '<=', Carbon::now()->toDateString());
            })->lazyById(100);

        foreach ($pendingEndBillingCancellations as $cancellation) {
            try {
                $service = $cancellation->clientService;

                if ($dryRun) {
                    $this->info("[Dry Run] Would process end-of-billing cancellation for Service #{$service->id}");
                    continue;
                }

                if (!$provisioning->terminateAccount($service)) {
                    $error = 'Provisioning service returned false';
                    $moduleActions->recordFailure($service, 'terminate', $error, null, 'daily-automation', [
                        'cancellation_id' => $cancellation->id,
                        'reason' => 'End of billing cancellation',
                    ]);
                    $this->error("Failed to process cancellation for Service #{$service->id}: {$error}");
                    continue;
                }

                $cancellation->update(['status' => 'completed']);
                $service->update(['status' => 'terminated']);
                $moduleActions->markCompleted($service, 'terminate');
                $this->logAction($service->user_id, "Auto-Terminated Service #{$service->id} (End of Billing Cancellation)");
                $this->info("Processed End of Billing Cancellation for Service #{$service->id}");
            } catch (\Exception $e) {
                $service = $cancellation->clientService;
                if ($service) {
                    $moduleActions->recordFailure($service, 'terminate', $e->getMessage(), null, 'daily-automation', [
                        'cancellation_id' => $cancellation->id,
                        'reason' => 'End of billing cancellation',
                    ]);
                }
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

    private function invoiceItemDescription(ClientService $service): string
    {
        $productName = $service->product?->name ?? 'Service #' . $service->id;

        return $productName . ' - ' . ucfirst($service->billing_cycle) . ' Renewal';
    }
}
