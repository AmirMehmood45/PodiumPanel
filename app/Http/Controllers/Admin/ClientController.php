<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = User::role('client')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        $clients = $query->paginate(15)->withQueryString();
        return view('admin.clients.index', compact('clients'));
    }

    public function export(\App\Services\ExportService $exporter, Request $request)
    {
        $query = User::role('client')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        $clients = $query->get();
        
        $columns = [
            'id' => 'Client ID',
            'name' => 'Name',
            'email' => 'Email',
            'company' => 'Company',
            'country' => 'Country',
            'status' => 'Status',
            'created_at' => 'Join Date'
        ];

        return $exporter->toCsv($clients, $columns, 'clients_export_' . date('Y-m-d'));
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'action' => 'required|in:deactivate',
            'ids' => 'required|array',
            'ids.*' => 'exists:users,id'
        ]);

        $clients = User::role('client')->whereIn('id', $request->ids)->get();

        foreach ($clients as $client) {
            $client->update(['status' => 'inactive']);
        }

        return back()->with('status', count($request->ids) . ' clients processed successfully.');
    }

    public function create()
    {
        return view('admin.clients.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $client = User::create(array_merge(
            $this->profileData($validated),
            ['password' => Hash::make($validated['password'])]
        ));
        $client->assignRole('client');

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('status', 'Client created successfully.');
    }

    public function show(User $client)
    {
        $this->ensureClient($client);

        $client->load(['services.product', 'services.server', 'invoices', 'tickets']);
        return view('admin.clients.show', compact('client'));
    }

    public function edit(User $client)
    {
        $this->ensureClient($client);

        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, User $client)
    {
        $this->ensureClient($client);

        $validated = $request->validate($this->rules($client));
        $client->update($this->profileData($validated));

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('status', 'Client updated successfully.');
    }

    public function destroy(User $client)
    {
        $this->ensureClient($client);

        $client->update(['status' => 'inactive']);

        return redirect()
            ->route('admin.clients.index')
            ->with('status', 'Client deactivated successfully.');
    }

    /**
     * Show cPHulk IP management for all of a client's cPanel services.
     */
    public function cphulk(User $client, \App\Services\WhmProvisioningService $whmService)
    {
        $this->ensureClient($client);

        $client->load(['services.server', 'services.product']);

        $cpanelServices = $client->services->filter(
            fn($s) => $s->server && $s->server->type === 'cpanel'
        );

        if ($cpanelServices->isEmpty()) {
            return back()->with('error', 'This client has no cPanel hosting services.');
        }

        // Build per-service whitelist/blacklist data
        $servicesWithLists = $cpanelServices->map(function ($service) use ($whmService) {
            $lists = $whmService->getCphulkLists($service->server);
            return array_merge(['service' => $service], $lists);
        })->values();

        return view('admin.clients.cphulk', compact('client', 'servicesWithLists'));
    }

    /**
     * Handle admin cPHulk actions for a client's service.
     */
    public function cphulkAction(Request $request, User $client, \App\Services\WhmProvisioningService $whmService)
    {
        $this->ensureClient($client);

        $serviceId = $request->input('service_id');
        $service   = $client->services()->with('server')->findOrFail($serviceId);

        if (!$service->server || $service->server->type !== 'cpanel') {
            return back()->with('error', 'Invalid service or not a cPanel server.');
        }

        $action = $request->input('action');
        $ip     = $request->input('ip_address');

        if ($action === 'add_whitelist') {
            $request->validate(['ip_address' => 'required|ip']);
            $success = $whmService->whitelistIp($service->server, $ip);
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} added to whitelist for {$service->domain}." : 'Failed to add IP to whitelist.');
        }

        if ($action === 'add_blacklist') {
            $request->validate(['ip_address' => 'required|ip']);
            $success = $whmService->blacklistIp($service->server, $ip, "Blacklisted by admin for client #{$client->id}");
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} added to blacklist for {$service->domain}." : 'Failed to add IP to blacklist.');
        }

        if ($action === 'remove') {
            $request->validate(['ip_address' => 'required|ip', 'list_name' => 'required|in:white,black']);
            $listName = $request->input('list_name');
            $success  = $whmService->removeIpFromList($service->server, $ip, $listName);
            $label    = $listName === 'white' ? 'whitelist' : 'blacklist';
            return back()->with($success ? 'status' : 'error',
                $success ? "IP {$ip} removed from {$label}." : "Failed to remove IP.");
        }

        return back()->with('error', 'Invalid action.');
    }

    private function rules(?User $client = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($client),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'address1' => ['nullable', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:active,inactive'],
        ];

        if ($client === null) {
            $rules['password'] = ['required', 'string', 'min:12', 'confirmed'];
        }

        return $rules;
    }

    private function profileData(array $validated): array
    {
        return collect($validated)
            ->only([
                'name',
                'email',
                'phone',
                'company',
                'country',
                'address1',
                'address2',
                'city',
                'state',
                'postal_code',
                'status',
            ])
            ->all();
    }

    private function ensureClient(User $client): void
    {
        abort_unless($client->hasRole('client'), 404);
    }

}
