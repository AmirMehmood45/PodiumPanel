<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Services\ModuleActionService;
use App\Services\ProvisioningService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ProvisionHostingAccount implements ShouldQueue
{
    public function __construct(
        private readonly ProvisioningService $provisioning,
        private readonly ModuleActionService $moduleActions,
    )
    {
    }

    /**
     * Handle the event.
     */
    public function handle(InvoicePaid $event): void
    {
        $invoice = $event->invoice;

        // Iterate through invoice items to find related services
        foreach ($invoice->items as $item) {
            $service = $item->service;

            if ($service) {
                // 1. Initial Provisioning
                if ($service->status === 'pending' && optional($service->product)->auto_setup === 'payment') {
                    Log::info("Provisioning account for Service ID: {$service->id} due to Invoice ID: {$invoice->id} payment");
                    if (optional($service->product)->type === 'hosting') {
                        if (!$this->provisioning->provisionAccount($service)) {
                            $this->moduleActions->recordFailure($service, 'provision', 'Provisioning service returned false', null, 'invoice-paid-listener', [
                                'invoice_id' => $invoice->id,
                            ]);
                            Log::error("Failed to provision service #{$service->id}: provisioning service returned false");
                        } else {
                            $this->moduleActions->markCompleted($service, 'provision');
                        }
                    } else {
                        // Mark active for non-hosting services
                        $service->update(['status' => 'active']);
                    }
                }

                // 2. Unsuspend if suspended
                if ($service->status === 'suspended') {
                    Log::info("Unsuspending account for Service ID: {$service->id} due to Invoice ID: {$invoice->id} payment");
                    try {
                        if (optional($service->product)->type === 'hosting') {
                            if (!$this->provisioning->unsuspendAccount($service)) {
                                $this->moduleActions->recordFailure($service, 'unsuspend', 'Provisioning service returned false', null, 'invoice-paid-listener', [
                                    'invoice_id' => $invoice->id,
                                ]);
                                Log::error("Failed to unsuspend service #{$service->id}: provisioning service returned false");
                                continue;
                            }
                            $this->moduleActions->markCompleted($service, 'unsuspend');
                        } else {
                            $service->update(['status' => 'active']);
                        }
                    } catch (\Exception $e) {
                        $this->moduleActions->recordFailure($service, 'unsuspend', $e->getMessage(), null, 'invoice-paid-listener', [
                            'invoice_id' => $invoice->id,
                        ]);
                        Log::error("Failed to unsuspend service #{$service->id}: " . $e->getMessage());
                    }
                }

                // 3. Advance the Next Due Date
                $nextDueDate = \Carbon\Carbon::parse($service->next_due_date ?? now());
                
                switch ($service->billing_cycle) {
                    case 'monthly':
                        $nextDueDate->addMonth();
                        break;
                    case 'quarterly':
                        $nextDueDate->addMonths(3);
                        break;
                    case 'semi_annually':
                        $nextDueDate->addMonths(6);
                        break;
                    case 'annually':
                        $nextDueDate->addYear();
                        break;
                    case 'biennially':
                        $nextDueDate->addYears(2);
                        break;
                    case 'triennially':
                        $nextDueDate->addYears(3);
                        break;
                }

                if (!in_array($service->billing_cycle, ['free', 'one-time'])) {
                    $service->update(['next_due_date' => $nextDueDate]);
                    Log::info("Advanced Next Due Date for Service ID: {$service->id} to {$nextDueDate->toDateString()}");
                }
            }
        }
    }
}
