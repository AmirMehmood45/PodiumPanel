<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Domain;
use App\Services\DomainRegistrationService;
use App\Models\User;
use App\Services\BillingService;

class DomainController extends Controller
{
    protected $domainService;
    protected $billingService;

    public function __construct(DomainRegistrationService $domainService, BillingService $billingService)
    {
        $this->domainService = $domainService;
        $this->billingService = $billingService;
    }

    public function index()
    {
        $domains = auth()->user()->domains()->orderBy('created_at', 'desc')->get();
        return view('client.domains.index', compact('domains'));
    }

    public function search(Request $request)
    {
        $query = strtolower($request->input('domain'));
        $available = null;
        $pricing = $this->domainService->getPricing();

        if ($query) {
            // Strip out http/www just in case
            $query = preg_replace('/^https?:\/\//', '', $query);
            $query = preg_replace('/^www\./', '', $query);

            $available = $this->domainService->checkAvailability($query);
        }

        return view('client.domains.search', compact('query', 'available', 'pricing'));
    }

    public function show(Domain $domain)
    {
        if ($domain->user_id !== auth()->id()) {
            abort(403);
        }
        return view('client.domains.show', compact('domain'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'domain_name' => 'required|string',
            'years' => 'required|integer|min:1|max:10'
        ]);

        $domainName = strtolower($request->domain_name);

        if (!$this->domainService->checkAvailability($domainName)) {
            return back()->with('error', 'Domain is no longer available.');
        }

        // Calculate price based on TLD
        $ext = '.' . pathinfo($domainName, PATHINFO_EXTENSION);
        $pricing = $this->domainService->getPricing();

        $pricePerYear = $pricing[$ext]['register'] ?? 15.00; // default 15 if not found
        $totalPrice = $pricePerYear * $request->years;

        // Create domain record as pending
        $domain = Domain::create([
            'user_id' => auth()->id(),
            'domain_name' => $domainName,
            'status' => 'pending',
            'recurring_amount' => $pricing[$ext]['renew'] ?? 15.00,
            'auto_renew' => true,
        ]);

        $invoice = $this->billingService->createInvoiceForItems(User::findOrFail(auth()->id()), [[
            'description' => "Domain Registration - {$domainName} ({$request->years} Year/s)",
            'amount' => $totalPrice,
        ]], [
            'currency' => \App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD',
            'due_date' => now(),
        ]);

        return redirect()->route('client.invoices.show', $invoice->id)->with('success', 'Invoice generated. Domain will be registered upon payment.');
    }

    public function manageDns(Domain $domain)
    {
        if ($domain->user_id !== auth()->id()) {
            abort(403);
        }

        // Sync local info just in case
        $this->domainService->syncDomainInfo($domain);

        $nameservers = $this->domainService->getNameservers($domain->domain_name);

        return view('client.domains.dns', compact('domain', 'nameservers'));
    }

    public function updateDns(Request $request, Domain $domain)
    {
        if ($domain->user_id !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'ns1' => 'required|string',
            'ns2' => 'required|string',
            'ns3' => 'nullable|string',
            'ns4' => 'nullable|string',
        ]);

        $nameservers = array_filter([$request->ns1, $request->ns2, $request->ns3, $request->ns4]);

        $success = $this->domainService->setNameservers($domain->domain_name, $nameservers);

        if ($success) {
            return back()->with('success', 'Nameservers updated successfully at the registrar.');
        }

        return back()->with('error', 'Failed to update nameservers via API.');
    }
}
