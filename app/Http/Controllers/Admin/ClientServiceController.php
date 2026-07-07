<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientService;
use App\Models\ActivityLog;
use App\Models\Domain;
use App\Services\ModuleActionService;
use App\Services\ProvisioningService;
use App\Services\NotificationService;
use App\Services\WhmProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClientServiceController extends Controller
{
    public function show($id)
    {
        $service = ClientService::with(['product', 'server', 'user', 'uptimeMonitors', 'moduleActions.user'])->findOrFail($id);
        $linkedDomain = $service->domain
            ? Domain::where('user_id', $service->user_id)
                ->where('domain_name', $service->domain)
                ->first()
            : null;

        return view('admin.services.show', compact('service', 'linkedDomain'));
    }

    public function sso(Request $request, $id, $app = 'cpaneld')
    {
        $service = ClientService::with('server')->findOrFail($id);
        Gate::authorize('manage', $service);
        
        if ($service->status !== 'active' || !$service->server || !$service->username) {
            return back()->with('error', 'Cannot perform SSO. Service is not active or has no server assigned.');
        }

        try {
            $url = app(WhmProvisioningService::class)->getSsoUrl($service, $app);

            if ($url) {
                return redirect()->away($url);
            }

            return back()->with('error', 'Single Sign-On failed. Please contact support.');
        } catch (\Exception $e) {
            return back()->with('error', 'Single Sign-On failed: ' . $e->getMessage());
        }
    }

    public function provision(Request $request, $id)
    {
        return $this->runLifecycleAction(
            $request,
            $id,
            'provision',
            ['pending'],
            'active',
            fn (ProvisioningService $provisioning, ClientService $service) => $provisioning->provisionAccount($service),
            'Account provisioned successfully.',
            'Provisioning failed. Service status was not changed.'
        );
    }

    public function suspend(Request $request, $id)
    {
        $reason = 'Manual admin suspension';

        return $this->runLifecycleAction(
            $request,
            $id,
            'suspend',
            ['active'],
            'suspended',
            fn (ProvisioningService $provisioning, ClientService $service) => $provisioning->suspendAccount($service, $reason),
            'Account suspended successfully.',
            'Suspension failed. Service status was not changed.'
        );
    }

    public function unsuspend(Request $request, $id)
    {
        return $this->runLifecycleAction(
            $request,
            $id,
            'unsuspend',
            ['suspended'],
            'active',
            fn (ProvisioningService $provisioning, ClientService $service) => $provisioning->unsuspendAccount($service),
            'Account unsuspended successfully.',
            'Unsuspension failed. Service status was not changed.'
        );
    }

    public function terminate(Request $request, $id)
    {
        return $this->runLifecycleAction(
            $request,
            $id,
            'terminate',
            ['active', 'suspended'],
            'terminated',
            fn (ProvisioningService $provisioning, ClientService $service) => $provisioning->terminateAccount($service),
            'Account terminated successfully.',
            'Termination failed. Service status was not changed.'
        );
    }

    private function runLifecycleAction(
        Request $request,
        int|string $id,
        string $action,
        array $allowedStatuses,
        string $successStatus,
        callable $callback,
        string $successMessage,
        string $failureMessage
    ) {
        $service = ClientService::with(['product', 'server', 'user'])->findOrFail($id);
        Gate::authorize('manage', $service);

        if (!in_array($service->status, $allowedStatuses, true)) {
            $this->logLifecycleAction($request, $service, $action, false, "Invalid status [{$service->status}]");

            return back()->with('error', ucfirst($action) . " is not allowed while the service is {$service->status}.");
        }

        $provisioning = app(ProvisioningService::class);
        $moduleActions = app(ModuleActionService::class);

        try {
            $succeeded = $callback($provisioning, $service);
        } catch (\Throwable $e) {
            $moduleActions->recordFailure($service, $action, $e->getMessage(), $request->user(), 'admin');
            $this->logLifecycleAction($request, $service, $action, false, $e->getMessage());

            return back()->with('error', $failureMessage);
        }

        if (!$succeeded) {
            $error = 'Provisioning adapter returned false';
            $moduleActions->recordFailure($service, $action, $error, $request->user(), 'admin');
            $this->logLifecycleAction($request, $service, $action, false, $error);

            return back()->with('error', $failureMessage);
        }

        $service->refresh();
        if ($service->status !== $successStatus) {
            $service->update(['status' => $successStatus]);
        }

        $moduleActions->markCompleted($service, $action);
        $this->logLifecycleAction($request, $service, $action, true);

        if ($action === 'suspend') {
            app(NotificationService::class)->sendServiceSuspended($service);
        }

        return back()->with('status', $successMessage);
    }

    private function logLifecycleAction(
        Request $request,
        ClientService $service,
        string $action,
        bool $succeeded,
        ?string $description = null
    ): void {
        $result = $succeeded ? 'succeeded' : 'failed';
        $domain = $service->domain ? " ({$service->domain})" : '';

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Admin service {$action} {$result} for Service #{$service->id}",
            'description' => $description ?: "Service #{$service->id}{$domain} {$action} {$result}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
