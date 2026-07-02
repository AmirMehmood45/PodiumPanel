<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\Server;
use Illuminate\Support\Facades\Crypt;

class ServerController extends Controller
{
    public function index()
    {
        $servers = Server::paginate(15);
        return view('admin.servers.index', compact('servers'));
    }

    public function create()
    {
        return view('admin.servers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'hostname' => 'required|string|unique:servers,hostname',
            'ip_address' => 'required|ip|unique:servers,ip_address',
            'type' => 'required|string|in:cpanel,plesk,directadmin',
            'username' => 'required|string',
            'api_token' => 'required|string',
            'max_accounts' => 'required|integer|min:1',
            'nameserver_1' => 'nullable|string',
            'nameserver_1_ip' => 'nullable|ip',
            'nameserver_2' => 'nullable|string',
            'nameserver_2_ip' => 'nullable|ip',
        ]);

        $validated['api_token'] = Crypt::encryptString($validated['api_token']);
        $validated['active_accounts'] = 0;
        $validated['status'] = 'active';

        Server::create($validated);

        return redirect()->route('admin.servers.index')->with('status', 'Server added successfully');
    }

    public function edit(Server $server)
    {
        return view('admin.servers.edit', compact('server'));
    }

    public function update(Request $request, Server $server)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'hostname' => 'required|string|unique:servers,hostname,' . $server->id,
            'ip_address' => 'required|ip|unique:servers,ip_address,' . $server->id,
            'type' => 'required|string|in:cpanel,plesk,directadmin',
            'username' => 'required|string',
            'api_token' => 'nullable|string',
            'max_accounts' => 'required|integer|min:1',
            'status' => 'required|string|in:active,full,maintenance',
            'nameserver_1' => 'nullable|string',
            'nameserver_1_ip' => 'nullable|ip',
            'nameserver_2' => 'nullable|string',
            'nameserver_2_ip' => 'nullable|ip',
        ]);

        if (!empty($validated['api_token'])) {
            $validated['api_token'] = Crypt::encryptString($validated['api_token']);
        } else {
            unset($validated['api_token']);
        }

        $server->update($validated);

        return redirect()->route('admin.servers.index')->with('status', 'Server updated successfully');
    }

    public function destroy(Server $server)
    {
        if ($server->active_accounts > 0) {
            return back()->withErrors(['error' => 'Cannot delete a server that has active accounts on it.']);
        }
        $server->delete();
        return redirect()->route('admin.servers.index')->with('status', 'Server deleted successfully');
    }

    public function syncAccounts(Server $server, \App\Services\WhmProvisioningService $whmService)
    {
        $accounts = $whmService->listAccounts($server);
        $importedCount = 0;
        $skippedCount = 0;

        foreach ($accounts as $account) {
            // Check if service already exists
            $exists = \App\Models\ClientService::where('domain', $account['domain'])
                ->orWhere('username', $account['user'])
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            // Find or create user by email
            $user = \App\Models\User::where('email', $account['email'])->first();
            if (!$user) {
                $user = \App\Models\User::create([
                    'name' => 'Imported Client',
                    'email' => $account['email'],
                    'password' => \Illuminate\Support\Facades\Hash::make(\Str::random(16)),
                    'status' => 'active'
                ]);
                $user->assignRole('client');
            }

            // Find or create product mapping (fallback to a generic product)
            $product = Product::with('pricings')->where('whm_package', $account['plan'])->first();
            if (!$product) {
                $product = Product::firstOrCreate(
                    ['whm_package' => $account['plan']],
                    [
                        'name' => 'Imported Plan: ' . $account['plan'],
                        'type' => 'hosting',
                        'pricing_type' => 'free',
                        'auto_setup' => 'manual',
                        'is_active' => false
                    ]
                )->load('pricings');
            }

            // Create service
            \App\Models\ClientService::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'server_id' => $server->id,
                'domain' => $account['domain'],
                'username' => $account['user'],
                'status' => $account['suspended'] ? 'suspended' : 'active',
                'billing_cycle' => 'monthly', // default
                'recurring_amount' => $this->importedRecurringAmount($product),
                'next_due_date' => now()->addMonth(), // arbitrary due date for imported accounts
            ]);

            $importedCount++;
        }

        // Update server active accounts count
        $server->update(['active_accounts' => \App\Models\ClientService::where('server_id', $server->id)->whereIn('status', ['active', 'suspended'])->count()]);

        return back()->with('status', "Sync complete. Imported: {$importedCount}, Skipped: {$skippedCount}");
    }

    private function importedRecurringAmount(Product $product): string
    {
        if ($product->pricing_type === 'free') {
            return '0.00';
        }

        $monthly = $product->pricings->first()?->monthly;

        return number_format((float) ($monthly ?? 0), 2, '.', '');
    }

    public function cphulk(Server $server, \App\Services\WhmProvisioningService $whmService)
    {
        if ($server->type !== 'cpanel') {
            return back()->with('error', 'cPHulk management is only available for cPanel servers.');
        }

        $statusResponse = $whmService->callWhmApi($server, 'cphulk_status');
        $cphulkStatus = $statusResponse['metadata']['result'] ?? 0;

        $blackListResponse = $whmService->callWhmApi($server, 'read_login_security_records', ['list_name' => 'black']);
        $blackList = $blackListResponse['data']['records'] ?? [];

        $whiteListResponse = $whmService->callWhmApi($server, 'read_login_security_records', ['list_name' => 'white']);
        $whiteList = $whiteListResponse['data']['records'] ?? [];

        return view('admin.servers.cphulk', compact('server', 'cphulkStatus', 'blackList', 'whiteList'));
    }

    public function cphulkAction(Request $request, Server $server, \App\Services\WhmProvisioningService $whmService)
    {
        if ($server->type !== 'cpanel') {
            return back()->with('error', 'cPHulk management is only available for cPanel servers.');
        }

        $action = $request->input('action');
        $ip = $request->input('ip_address');

        if ($action === 'flush') {
            $response = $whmService->callWhmApi($server, 'flush_cphulk_login_history');
            if (!$this->whmApiSucceeded($response)) {
                return back()->with('error', $this->whmApiFailureMessage($response, 'Failed to flush cPHulk login history.'));
            }

            return back()->with('status', 'cPHulk login history flushed successfully.');
        }

        if ($action === 'add_whitelist') {
            $request->validate(['ip_address' => 'required|ip']);
            $response = $whmService->callWhmApi($server, 'add_login_security_record', ['ip' => $ip, 'record_type' => 'whitelist', 'comment' => 'Added by WHMCS Admin']);
            if (!$this->whmApiSucceeded($response)) {
                return back()->with('error', $this->whmApiFailureMessage($response, "Failed to add IP $ip to Whitelist."));
            }

            return back()->with('status', "IP $ip added to Whitelist.");
        }

        if ($action === 'add_blacklist') {
            $request->validate(['ip_address' => 'required|ip']);
            $response = $whmService->callWhmApi($server, 'add_login_security_record', ['ip' => $ip, 'record_type' => 'blacklist', 'comment' => 'Added by WHMCS Admin']);
            if (!$this->whmApiSucceeded($response)) {
                return back()->with('error', $this->whmApiFailureMessage($response, "Failed to add IP $ip to Blacklist."));
            }

            return back()->with('status', "IP $ip added to Blacklist.");
        }

        if ($action === 'delete') {
            $request->validate(['ip_address' => 'required|ip', 'list_name' => 'required|in:black,white']);
            $listName = $request->input('list_name');
            $response = $whmService->callWhmApi($server, 'delete_login_security_record', ['ip' => $ip, 'list_name' => $listName]);
            if (!$this->whmApiSucceeded($response)) {
                return back()->with('error', $this->whmApiFailureMessage($response, "Failed to remove IP $ip from $listName list."));
            }

            return back()->with('status', "IP $ip removed from $listName list.");
        }

        return back()->with('error', 'Invalid action.');
    }

    private function whmApiSucceeded(?array $response): bool
    {
        return (int) data_get($response, 'metadata.result', 0) === 1;
    }

    private function whmApiFailureMessage(?array $response, string $fallback): string
    {
        $reason = trim((string) data_get($response, 'metadata.reason', ''));

        if ($reason === '') {
            return $fallback;
        }

        return "{$fallback} WHM response: {$reason}";
    }
}
