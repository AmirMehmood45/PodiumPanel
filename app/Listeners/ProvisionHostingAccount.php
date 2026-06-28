<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\ClientService;
use App\Services\WhmProvisioningService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ProvisionHostingAccount implements ShouldQueue
{
    /**
     * Handle the event.
     */
    public function handle(InvoicePaid $event): void
    {
        $invoice = $event->invoice;
        $whm = new WhmProvisioningService();

        // Iterate through invoice items to find related services
        foreach ($invoice->items as $item) {
            $service = $item->service;

            if ($service) {
                // 1. Initial Provisioning
                if ($service->status === 'pending' && optional($service->product)->auto_setup === 'payment') {
                    Log::info("Provisioning account for Service ID: {$service->id} due to Invoice ID: {$invoice->id} payment");
                    if (optional($service->product)->type === 'hosting') {
                        $whm->provisionAccount($service);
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
                            $whm->unsuspend($service);
                        }
                        $service->update(['status' => 'active']);
                    } catch (\Exception $e) {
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
