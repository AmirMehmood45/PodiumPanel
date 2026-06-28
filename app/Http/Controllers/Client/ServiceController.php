<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['product', 'server']);

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search !== '') {
            $query->where(function($q) use ($request) {
                $q->where('domain', 'LIKE', '%' . $request->search . '%')
                  ->orWhereHas('product', function($sq) use ($request) {
                      $sq->where('name', 'LIKE', '%' . $request->search . '%');
                  });
            });
        }

        $services = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('client.services.index', compact('services'));
    }

    public function show(Request $request, $id)
    {
        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['product', 'server'])
            ->findOrFail($id);

        $monitors = \App\Models\UptimeMonitor::where('client_service_id', $service->id)->get();

        $isIpBlacklisted = false;
        if ($service->status === 'active' && $service->server) {
            $whm = new \App\Services\WhmProvisioningService();
            $isIpBlacklisted = $whm->isIpBlacklisted($service->server, $request->ip());
        }

        return view('client.services.show', compact('service', 'monitors', 'isIpBlacklisted'));
    }

    public function create()
    {
        $products = \App\Models\Product::with('pricings')->where('is_active', true)->get();
        return view('client.services.create', compact('products'));
    }

    public function order(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'domain' => 'nullable|string',
            'billing_cycle' => 'required|string|in:monthly,quarterly,semi_annually,annually,biennially,triennially,one-time,free',
            'coupon_code' => 'nullable|string|max:64',
        ]);

        $fraudService = app(\App\Services\FraudProtectionService::class);
        $fraudCheck = $fraudService->checkFraud($request, $request->user());

        if ($fraudCheck['is_fraud']) {
            return redirect()->back()->with('error', 'Order declined: ' . $fraudCheck['reason']);
        }

        if ($fraudCheck['requires_review'] ?? false) {
            return redirect()->back()->with('status', 'Order held for manual review: ' . $fraudCheck['reason']);
        }

        $product = \App\Models\Product::with('pricings')->findOrFail($validated['product_id']);

        $pricing = $product->pricings->first();
        $amount = 0;
        $setupFee = 0;

        if ($product->pricing_type !== 'free' && $pricing) {
            $cycle = $validated['billing_cycle'];
            if ($product->pricing_type === 'recurring') {
                $amount = $pricing->{$cycle};
            } elseif ($product->pricing_type === 'one-time') {
                $amount = $pricing->monthly; // Used as the one-time field in our DB schema
            }
            $setupFee = $pricing->setup_fee ?? 0;
        }

        $service = \App\Models\ClientService::create([
            'user_id' => $request->user()->getOwnerId(),
            'product_id' => $product->id,
            'domain' => $validated['domain'] ?? null,
            'status' => 'pending',
            'billing_cycle' => $validated['billing_cycle'],
            'recurring_amount' => $amount,
            'next_due_date' => now(), // due immediately for first payment
        ]);

        if ($product->pricing_type !== 'free') {
            $lineItems = [];

            if ($amount > 0) {
                $lineItems[] = [
                    'description' => $product->name . ' - ' . ucfirst($validated['billing_cycle']),
                    'amount' => $amount,
                    'related_service_id' => $service->id,
                    'product_id' => $product->id,
                ];
            }

            if ($setupFee > 0) {
                $lineItems[] = [
                    'description' => 'Setup Fee',
                    'amount' => $setupFee,
                    'product_id' => $product->id,
                ];
            }

            $invoice = app(\App\Services\BillingService::class)->createInvoiceForItems(
                \App\Models\User::findOrFail($request->user()->getOwnerId()),
                $lineItems,
                [
                    'currency' => $pricing->currency_code ?? (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
                    'due_date' => now(),
                ],
                $validated['coupon_code'] ?? null,
            );

            $notificationService = app(\App\Services\NotificationService::class);
            if ($request->user()->phone) {
                $notificationService->sendWhatsApp($request->user()->phone, 'Your order for ' . $product->name . ' has been received. Please pay invoice #' . $invoice->id . ' to activate.');
            }
            return redirect()->route('client.invoices.show', $invoice)->with('status', 'Order placed successfully. Please pay your invoice to activate.');
        }

        $notificationService = app(\App\Services\NotificationService::class);
        if ($request->user()->phone) {
            $notificationService->sendWhatsApp($request->user()->phone, 'Your free service ' . $product->name . ' has been activated!');
        }
        return redirect()->route('client.services.index')->with('status', 'Service ordered successfully!');
    }

    public function sso(Request $request, $id, $app = 'cpaneld')
    {
        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['server'])
            ->findOrFail($id);

        if ($service->status !== 'active') {
            return redirect()->back()->with('error', 'Service must be active to login.');
        }

        $whm = new \App\Services\WhmProvisioningService();
        $url = $whm->getSsoUrl($service, $app);

        if ($url) {
            return redirect()->away($url);
        }

        return redirect()->back()->with('error', 'Single Sign-On failed. Please contact support.');
    }

    public function addMonitor(Request $request, $id)
    {
        $validated = $request->validate([
            'url' => 'required|url|max:255'
        ]);

        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())->findOrFail($id);

        \App\Models\UptimeMonitor::create([
            'client_service_id' => $service->id,
            'url' => $validated['url'],
            'status' => 'up'
        ]);

        return redirect()->back()->with('status', 'Uptime Monitor added successfully!');
    }

    public function deleteMonitor(Request $request, $id, $monitorId)
    {
        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())->findOrFail($id);
        $monitor = \App\Models\UptimeMonitor::where('client_service_id', $service->id)->findOrFail($monitorId);
        $monitor->delete();

        return redirect()->back()->with('status', 'Uptime Monitor deleted successfully!');
    }

    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'cancellation_type' => 'required|in:immediate,end_of_billing_period',
            'cancellation_reason' => 'required|string|max:1000'
        ]);

        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())->findOrFail($id);

        if ($service->cancellation()->exists()) {
            return redirect()->back()->withErrors(['cancellation' => 'A cancellation request already exists for this service.']);
        }

        $service->cancellation()->create([
            'type' => $validated['cancellation_type'],
            'reason' => $validated['cancellation_reason'],
            'status' => 'pending'
        ]);

        // Also add an audit log
        \App\Models\ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => "Requested Cancellation ({$validated['cancellation_type']}) for Service #{$service->id}",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->back()->with('status', 'Your cancellation request has been submitted successfully.');
    }

    public function upgrade(\Illuminate\Http\Request $request, $id)
    {
        return back()->with('error', 'Not implemented');
    }

    public function whitelistIp(Request $request, $id)
    {
        $validated = $request->validate([
            'ip_address' => 'required|ip'
        ]);

        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['server'])
            ->findOrFail($id);

        if (!$service->server) {
            return redirect()->back()->with('error', 'No server associated with this service.');
        }

        $whm = new \App\Services\WhmProvisioningService();
        $success = $whm->whitelistIp($service->server, $validated['ip_address']);

        if ($success) {
            return redirect()->back()->with('status', 'IP Address ' . $validated['ip_address'] . ' has been successfully whitelisted in cPHulk.');
        }

        return redirect()->back()->with('error', 'Failed to whitelist IP Address. Please contact support.');
    }

    /**
     * Show the cPHulk IP management page for a client service.
     */
    public function cphulk(Request $request, $id)
    {
        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['server', 'product'])
            ->findOrFail($id);

        if (!$service->server || $service->server->type !== 'cpanel') {
            return back()->with('error', 'cPHulk management is only available for cPanel hosting services.');
        }

        $whm   = new \App\Services\WhmProvisioningService();
        $lists = $whm->getCphulkLists($service->server);
        $clientIp = $request->ip();

        return view('client.services.cphulk', array_merge(compact('service', 'clientIp'), $lists));
    }

    /**
     * Handle cPHulk whitelist/blacklist actions submitted from client area.
     */
    public function cphulkAction(Request $request, $id)
    {
        $service = \App\Models\ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['server'])
            ->findOrFail($id);

        if (!$service->server || $service->server->type !== 'cpanel') {
            return back()->with('error', 'cPHulk management is only available for cPanel hosting services.');
        }

        $action = $request->input('action');
        $whm    = new \App\Services\WhmProvisioningService();

        if ($action === 'add_whitelist') {
            $request->validate(['ip_address' => 'required|ip']);
            $ip = $request->input('ip_address');
            $success = $whm->whitelistIp($service->server, $ip);
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} added to whitelist." : 'Failed to whitelist IP.');
        }

        if ($action === 'add_blacklist') {
            $request->validate(['ip_address' => 'required|ip']);
            $ip = $request->input('ip_address');
            $success = $whm->blacklistIp($service->server, $ip, 'Blacklisted via Client Area');
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} added to blacklist." : 'Failed to blacklist IP.');
        }

        if ($action === 'remove') {
            $request->validate(['ip_address' => 'required|ip', 'list_name' => 'required|in:white,black']);
            $ip       = $request->input('ip_address');
            $listName = $request->input('list_name');
            $success  = $whm->removeIpFromList($service->server, $ip, $listName);
            $label    = $listName === 'white' ? 'whitelist' : 'blacklist';
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} removed from {$label}." : "Failed to remove IP from {$label}.");
        }

        return back()->with('error', 'Invalid action.');
    }

    /**
     * cPHulk overview: lists all of the client's cPanel services
     * so they can pick one and manage its IP whitelist/blacklist.
     */
    public function cphulkOverview(Request $request)
    {
        $userId   = $request->user()->getOwnerId();
        $services = \App\Models\ClientService::where('user_id', $userId)
            ->with(['server', 'product'])
            ->get()
            ->filter(fn($s) => $s->server && $s->server->type === 'cpanel')
            ->values();

        return view('client.services.cphulk-overview', compact('services'));
    }
}
