<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Services\ProvisioningService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessBillingAutomation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:automation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process automated billing: invoice generation, suspensions, and terminations.';

    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService, ProvisioningService $provisioning)
    {
        $this->info('Starting Billing Automation Cycle...');

        $this->generateInvoices($notificationService);
        $this->processLateFees();
        $this->processSuspensions($notificationService, $provisioning);

        $this->info('Billing Automation Cycle Complete.');
    }

    protected function generateInvoices(NotificationService $notificationService)
    {
        $this->info('Checking for services requiring new invoices...');

        // Find active services that are not free or one-time, approaching within 7 days
        $targetDate = Carbon::now()->addDays(7);

        $services = ClientService::with(['product', 'user'])
            ->whereNotIn('billing_cycle', ['free', 'one-time'])
            ->where('status', 'active')
            ->whereDate('next_due_date', '<=', $targetDate->toDateString())
            ->get();

        foreach ($services as $service) {
            // Check if an unpaid invoice already exists for this service
            $hasUnpaidInvoice = Invoice::where('user_id', $service->user_id)
                ->where('status', 'unpaid')
                ->whereHas('items', function ($query) use ($service) {
                    $query->where('related_service_id', $service->id);
                })
                ->exists();

            if ($hasUnpaidInvoice) {
                continue; // Invoice already generated for this cycle
            }

            // Generate Invoice
            $invoice = Invoice::create([
                'user_id' => $service->user_id,
                'status' => 'unpaid',
                'subtotal' => $service->recurring_amount,
                'tax' => 0, // Implement tax logic if needed
                'total' => $service->recurring_amount,
                'currency' => \App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD', // Default or fetch from user
                'due_date' => $service->next_due_date,
            ]);

            $invoice->items()->create([
                'description' => $service->product->name . ' - ' . ucfirst($service->billing_cycle) . ' Renewal',
                'amount' => $service->recurring_amount,
                'related_service_id' => $service->id,
            ]);

            $this->info("Generated Invoice #{$invoice->id} for Service #{$service->id}");

            // Notify User
            $notificationService->sendInvoiceGenerated($invoice);

            if ($service->user->phone) {
                $notificationService->sendWhatsApp(
                    $service->user->phone,
                    "Hello {$service->user->name}, your upcoming invoice #{$invoice->id} for {$service->product->name} has been generated. Total: \${$invoice->total}. Due by: " . Carbon::parse($invoice->due_date)->format('M d, Y') . "."
                );
            }
        }
    }

    protected function processSuspensions(NotificationService $notificationService, ProvisioningService $provisioning)
    {
        $this->info('Checking for overdue invoices requiring suspension...');

        // Suspension grace period: 3 days after due date
        $suspensionDate = Carbon::now()->subDays(3);

        $overdueInvoices = Invoice::with(['items.service', 'user'])
            ->where('status', 'unpaid')
            ->whereDate('due_date', '<=', $suspensionDate->toDateString())
            ->get();

        foreach ($overdueInvoices as $invoice) {
            foreach ($invoice->items as $item) {
                $service = $item->service;

                if ($service && $service->status === 'active') {

                    // Attempt WHM Suspension
                    try {
                        $suspended = $provisioning->suspendAccount($service, 'Overdue Invoice #' . $invoice->id);

                        if (!$suspended) {
                            Log::error("Failed to suspend service #{$service->id}: provisioning returned false");
                            $this->error("Failed to suspend service #{$service->id}");
                            continue;
                        }

                        $service->update(['status' => 'suspended']);
                        $this->info("Suspended Service #{$service->id} due to unpaid Invoice #{$invoice->id}");

                        $notificationService->sendServiceSuspended($service, $invoice);

                        if ($invoice->user->phone) {
                            $notificationService->sendWhatsApp(
                                $invoice->user->phone,
                                "URGENT: Your service '{$service->product->name}' has been suspended due to overdue Invoice #{$invoice->id}. Please pay immediately to restore service."
                            );
                        }

                    } catch (\Exception $e) {
                        Log::error("Failed to suspend service #{$service->id}: " . $e->getMessage());
                        $this->error("Failed to suspend service #{$service->id}");
                    }
                }
            }
        }
    }

    protected function processLateFees()
    {
        $this->info('Checking for overdue invoices requiring late fees...');

        // Apply late fee 1 day after due date
        $lateFeeDate = Carbon::now()->subDays(1);
        $lateFeePercentage = \App\Models\Setting::where('key', 'late_fee_percentage')->value('value') ?? 10;

        if ($lateFeePercentage <= 0) {
            return;
        }

        $overdueInvoices = Invoice::where('status', 'unpaid')
            ->whereDate('due_date', '<=', $lateFeeDate->toDateString())
            ->whereDoesntHave('items', function ($query) {
                $query->where('description', 'like', '%Late Fee%');
            })
            ->get();

        foreach ($overdueInvoices as $invoice) {
            $baseAmount = $invoice->subtotal > 0 ? $invoice->subtotal : $invoice->total;
            $lateFeeAmount = round($baseAmount * ($lateFeePercentage / 100), 2);

            if ($lateFeeAmount > 0) {
                $invoice->items()->create([
                    'description' => 'Late Fee (' . $lateFeePercentage . '%)',
                    'amount' => $lateFeeAmount,
                ]);

                // Recalculate invoice totals
                $newSubtotal = $invoice->items()->sum('amount');
                $invoice->update([
                    'subtotal' => $newSubtotal,
                    'total' => $newSubtotal + $invoice->tax,
                ]);

                $this->info("Applied \${$lateFeeAmount} Late Fee to Invoice #{$invoice->id}");
            }
        }
    }
}
