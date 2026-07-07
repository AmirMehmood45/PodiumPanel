<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ModuleAction;
use App\Services\ModuleActionService;
use App\Services\ProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ModuleActionController extends Controller
{
    public function retry(
        Request $request,
        ModuleAction $moduleAction,
        ModuleActionService $actions,
        ProvisioningService $provisioning,
    ) {
        $service = $moduleAction->service()->firstOrFail();
        Gate::authorize('manage', $service);

        if ($actions->retry($moduleAction, $provisioning, $request->user())) {
            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => "Retried module action {$moduleAction->action} succeeded for Service #{$service->id}",
                'description' => "Module action #{$moduleAction->id} completed after retry.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('status', 'Module action retried successfully.');
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Retried module action {$moduleAction->action} failed for Service #{$service->id}",
            'description' => "Module action #{$moduleAction->id} failed during retry.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('error', 'Module action retry failed. Service status was not changed.');
    }
}
