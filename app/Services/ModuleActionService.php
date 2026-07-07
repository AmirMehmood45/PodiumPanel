<?php

namespace App\Services;

use App\Models\ClientService;
use App\Models\ActivityLog;
use App\Models\ClientServiceChange;
use App\Models\ModuleAction;
use App\Models\Product;
use App\Models\User;
use InvalidArgumentException;

class ModuleActionService
{
    private const SUCCESS_STATUSES = [
        'provision' => 'active',
        'suspend' => 'suspended',
        'unsuspend' => 'active',
        'terminate' => 'terminated',
    ];

    public function recordFailure(
        ClientService $service,
        string $action,
        string $error,
        ?User $user = null,
        string $source = 'system',
        array $payload = [],
    ): ModuleAction {
        $moduleAction = ModuleAction::where('client_service_id', $service->id)
            ->where('action', $action)
            ->whereIn('status', [ModuleAction::STATUS_FAILED, ModuleAction::STATUS_PROCESSING])
            ->latest()
            ->first();

        $attributes = [
            'client_service_id' => $service->id,
            'user_id' => $user?->id,
            'action' => $action,
            'status' => ModuleAction::STATUS_FAILED,
            'source' => $source,
            'last_error' => $error,
            'payload' => $payload,
        ];

        if ($moduleAction) {
            $moduleAction->update($attributes);
        } else {
            $moduleAction = ModuleAction::create($attributes);
        }

        ActivityLog::create([
            'user_id' => $user?->id,
            'action' => "Module action {$action} failed for Service #{$service->id}",
            'description' => $error,
            'ip_address' => '127.0.0.1',
        ]);

        return $moduleAction;
    }

    public function markCompleted(ClientService $service, string $action): void
    {
        ModuleAction::where('client_service_id', $service->id)
            ->where('action', $action)
            ->whereIn('status', [ModuleAction::STATUS_FAILED, ModuleAction::STATUS_PROCESSING])
            ->update([
                'status' => ModuleAction::STATUS_COMPLETED,
                'completed_at' => now(),
                'last_error' => null,
            ]);
    }

    public function retry(ModuleAction $moduleAction, ProvisioningService $provisioning, ?User $user = null): bool
    {
        if (!in_array($moduleAction->status, [ModuleAction::STATUS_FAILED, ModuleAction::STATUS_PROCESSING], true)) {
            throw new InvalidArgumentException('Only failed module actions can be retried.');
        }

        $service = $moduleAction->service()->with(['product', 'server', 'user'])->firstOrFail();

        $moduleAction->update([
            'status' => ModuleAction::STATUS_PROCESSING,
            'attempts' => $moduleAction->attempts + 1,
            'last_attempted_at' => now(),
            'user_id' => $user?->id ?? $moduleAction->user_id,
        ]);

        $succeeded = $this->run($moduleAction->action, $service, $provisioning, $moduleAction->payload ?? []);

        if (!$succeeded) {
            $moduleAction->update([
                'status' => ModuleAction::STATUS_FAILED,
                'last_error' => 'Provisioning adapter returned false during retry.',
            ]);

            return false;
        }

        $successStatus = self::SUCCESS_STATUSES[$moduleAction->action] ?? null;

        if ($successStatus && $service->fresh()->status !== $successStatus) {
            $service->update(['status' => $successStatus]);
        }

        $moduleAction->update([
            'status' => ModuleAction::STATUS_COMPLETED,
            'completed_at' => now(),
            'last_error' => null,
        ]);

        return true;
    }

    private function run(string $action, ClientService $service, ProvisioningService $provisioning, array $payload): bool
    {
        return match ($action) {
            'provision' => $provisioning->provisionAccount($service),
            'suspend' => $provisioning->suspendAccount($service, $payload['reason'] ?? 'Module action retry'),
            'unsuspend' => $provisioning->unsuspendAccount($service),
            'terminate' => $provisioning->terminateAccount($service),
            'change_package' => $this->runPackageChange($service, $provisioning, $payload),
            default => throw new InvalidArgumentException("Unsupported module action [{$action}]."),
        };
    }

    private function runPackageChange(ClientService $service, ProvisioningService $provisioning, array $payload): bool
    {
        $change = ClientServiceChange::find($payload['service_change_id'] ?? null);
        $product = Product::find($payload['target_product_id'] ?? null);

        if (!$change || !$product) {
            throw new InvalidArgumentException('Package-change retry payload is incomplete.');
        }

        if (!$provisioning->changePackage($service, $product)) {
            $change->update([
                'status' => ClientServiceChange::STATUS_FAILED,
                'failed_at' => now(),
                'failure_reason' => 'Provisioning adapter returned false during retry.',
            ]);

            return false;
        }

        $service->update([
            'product_id' => $product->id,
            'billing_cycle' => $payload['billing_cycle'] ?? $service->billing_cycle,
            'recurring_amount' => $payload['new_recurring_amount'] ?? $change->new_recurring_amount,
        ]);

        $change->update([
            'status' => ClientServiceChange::STATUS_COMPLETED,
            'processed_at' => now(),
            'failure_reason' => null,
        ]);

        return true;
    }
}
