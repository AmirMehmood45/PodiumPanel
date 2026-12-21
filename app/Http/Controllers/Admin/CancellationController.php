<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleActionService;
use App\Services\ProvisioningService;
use Illuminate\Http\Request;

class CancellationController extends Controller
{
    public function index()
    {
        $cancellations = \App\Models\Cancellation::with(['clientService.user', 'clientService.product'])->latest()->paginate(20);
        return view('admin.cancellations.index', compact('cancellations'));
    }

    public function destroy(Request $request, $id)
    {
        $cancellation = \App\Models\Cancellation::findOrFail($id);

        // Find the associated service
        $service = $cancellation->clientService;

        // Terminate the service via provisioning
        $provisioning = app(ProvisioningService::class);
        $moduleActions = app(ModuleActionService::class);

        if (!$provisioning->terminateAccount($service)) {
            $moduleActions->recordFailure($service, 'terminate', 'Provisioning termination returned false', $request->user(), 'admin-cancellation', [
                'cancellation_id' => $cancellation->id,
            ]);
            return redirect()->back()->with('error', 'Provisioning termination failed. Cancellation request was not completed.');
        }

        // Update cancellation and service status
        $cancellation->update(['status' => 'completed']);
        $service->update(['status' => 'terminated']);
        $moduleActions->markCompleted($service, 'terminate');

        \App\Models\ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => "Processed Cancellation Request for Service #{$service->id}",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->back()->with('status', 'Service terminated and cancellation request completed successfully.');
    }

    public function deleteRequest(Request $request, $id)
    {
        $cancellation = \App\Models\Cancellation::findOrFail($id);
        $cancellation->delete();

        return redirect()->back()->with('status', 'Cancellation request deleted successfully without terminating the service.');
    }
}
