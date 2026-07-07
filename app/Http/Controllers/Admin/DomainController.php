<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Domain;
use App\Models\User;
use App\Services\DomainRegistrationService;

class DomainController extends Controller
{
    protected $domainService;

    public function __construct(DomainRegistrationService $domainService)
    {
        $this->domainService = $domainService;
    }

    public function index(Request $request)
    {
        $query = Domain::with('user');

        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where('domain_name', 'like', "%{$searchTerm}%")
                  ->orWhereHas('user', function($q) use ($searchTerm) {
                      $q->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('email', 'like', "%{$searchTerm}%");
                  });
        }

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        $domains = $query->orderBy('created_at', 'desc')->paginate(20);
        return view('admin.domains.index', compact('domains'));
    }

    public function create()
    {
        $users = \App\Models\User::orderBy('name')->get();
        return view('admin.domains.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'domain_name' => 'required|string|unique:domains,domain_name',
            'years' => 'required|integer|min:1|max:10',
            'recurring_amount' => 'required|numeric',
        ]);

        $domain = Domain::create([
            'user_id' => $request->user_id,
            'domain_name' => strtolower($request->domain_name),
            'recurring_amount' => $request->recurring_amount,
            'status' => 'pending',
            'auto_renew' => true,
        ]);

        $success = $this->domainService->registerDomain($domain, $request->years);

        if ($success) {
            return redirect()->route('admin.domains.show', $domain)->with('success', 'Domain successfully registered via Namecheap API.');
        }

        return redirect()->route('admin.domains.show', $domain)->with('error', 'Domain added locally, but API registration failed. Check logs.');
    }

    public function createTransfer()
    {
        $users = User::all();
        return view('admin.domains.transfer', compact('users'));
    }

    public function processTransfer(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'domain_name' => 'required|string|unique:domains,domain_name',
            'years' => 'required|integer|min:1|max:10',
            'epp_code' => 'required|string',
            'recurring_amount' => 'required|numeric',
        ]);

        $domain = Domain::create([
            'user_id' => $request->user_id,
            'domain_name' => strtolower($request->domain_name),
            'recurring_amount' => $request->recurring_amount,
            'status' => 'pending_transfer',
            'transfer_status' => 'submitted',
            'transfer_years' => $request->years,
            'transfer_auth_code' => $request->epp_code,
            'auto_renew' => true,
        ]);

        $success = $this->domainService->transferDomain($domain, $request->epp_code, $request->years);

        if ($success) {
            return redirect()->route('admin.domains.show', $domain)->with('success', 'Domain transfer initiated successfully.');
        }

        return redirect()->route('admin.domains.show', $domain)->with('error', 'Domain added locally, but API transfer failed. Check logs.');
    }

    public function show(Domain $domain)
    {
        // Try to get live info
        if ($domain->status === 'pending_transfer') {
            $this->domainService->syncTransferStatus($domain);
            $domain->refresh();
        } else {
            $this->domainService->syncDomainInfo($domain);
        }

        $nameservers = $this->domainService->getNameservers($domain->domain_name);
        $dnsRecords = $this->domainService->getDnsRecords($domain->domain_name);
        $contacts = $this->domainService->getContacts($domain->domain_name);
        $emailForwards = $this->domainService->getEmailForwarding($domain->domain_name);
        
        return view('admin.domains.show', compact('domain', 'nameservers', 'dnsRecords', 'contacts', 'emailForwards'));
    }

    public function update(Request $request, Domain $domain)
    {
        $request->validate([
            'status' => 'required|string',
            'expiry_date' => 'nullable|date',
            'recurring_amount' => 'nullable|numeric',
            'auto_renew' => 'boolean'
        ]);

        $domain->update([
            'status' => $request->status,
            'expiry_date' => $request->expiry_date,
            'recurring_amount' => $request->recurring_amount,
            'auto_renew' => $request->boolean('auto_renew'),
        ]);

        return back()->with('success', 'Domain updated successfully.');
    }

    public function sync(Domain $domain)
    {
        if ($domain->status === 'pending_transfer') {
            $this->domainService->syncTransferStatus($domain);
        } else {
            $this->domainService->syncDomainInfo($domain);
        }

        return back()->with('success', 'Domain synchronized with registrar successfully.');
    }

    public function getEpp(Domain $domain)
    {
        $eppCode = $this->domainService->getEppCode($domain);

        if (!$eppCode) {
            return back()->with('error', 'Unable to retrieve a registrar-confirmed EPP code. Check registrar credentials and domain status.');
        }

        return back()->with('success', "The registrar-confirmed EPP Code is: {$eppCode}");
    }

    public function renew(Domain $domain)
    {
        if ($this->domainService->renewDomain($domain, 1)) {
            return back()->with('success', 'Domain renewed successfully at the registrar.');
        }

        return back()->with('error', 'Domain renewal failed at the registrar. Local expiry date was not changed.');
    }

    public function updateNameservers(Request $request, Domain $domain)
    {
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

    public function updateDnsRecords(Request $request, Domain $domain)
    {
        $records = [];
        if ($request->has('dns_record_name')) {
            foreach ($request->dns_record_name as $i => $name) {
                if (!empty($name) && !empty($request->dns_record_address[$i])) {
                    $records[] = [
                        'Name' => $name,
                        'Type' => $request->dns_record_type[$i],
                        'Address' => $request->dns_record_address[$i],
                        'MXPref' => $request->dns_record_mxpref[$i] ?? '10',
                        'TTL' => '1800' // Default TTL
                    ];
                }
            }
        }

        $success = $this->domainService->setDnsRecords($domain->domain_name, $records);

        if ($success) {
            return back()->with('success', 'Advanced DNS Zone updated successfully via Namecheap API.');
        }

        return back()->with('error', 'Failed to update DNS Zone via API. (Note: Namecheap requires default nameservers to use this feature).');
    }

    public function toggleLock(Request $request, Domain $domain)
    {
        $status = $request->has('registrar_lock');
        
        $success = $this->domainService->toggleRegistrarLock($domain->domain_name, $status);
        if ($success) {
            $domain->update(['registrar_lock' => $status]);
            return back()->with('success', 'Registrar Lock status updated successfully.');
        }

        return back()->with('error', 'Failed to update Registrar Lock status via API.');
    }

    public function togglePrivacy(Domain $domain)
    {
        $newState = !$domain->privacy_protection;
        
        $success = $this->domainService->togglePrivacyProtection($domain->domain_name, $newState);

        if ($success) {
            $domain->update(['privacy_protection' => $newState]);
            return back()->with('success', 'WHOIS Privacy ' . ($newState ? 'enabled' : 'disabled') . ' successfully.');
        }

        return back()->with('error', 'Failed to update WHOIS Privacy via API.');
    }

    public function togglePremiumDns(Request $request, Domain $domain)
    {
        $newState = $request->boolean('premium_dns');

        if ($this->domainService->setPremiumDns($domain, $newState)) {
            $domain->update(['premium_dns' => $newState]);

            return back()->with('success', 'Premium DNS ' . ($newState ? 'enabled' : 'disabled') . ' successfully at the registrar.');
        }

        return back()->with('error', 'Premium DNS was not changed because the registrar did not confirm the request.');
    }

    public function updateContacts(Request $request, Domain $domain)
    {
        $contactData = $request->input('contacts', []);

        $success = $this->domainService->setContacts($domain->domain_name, $contactData);
        if ($success) {
            return back()->with('success', 'WHOIS Contacts updated successfully.');
        }

        return back()->with('error', 'Failed to update WHOIS Contacts via API.');
    }

    public function updateEmailForwarding(Request $request, Domain $domain)
    {
        $forwards = [];
        if ($request->has('mailbox')) {
            foreach ($request->mailbox as $i => $mailbox) {
                if (!empty($mailbox) && !empty($request->forward_to[$i])) {
                    $forwards[] = [
                        'MailBox' => $mailbox,
                        'ForwardTo' => $request->forward_to[$i]
                    ];
                }
            }
        }

        $success = $this->domainService->setEmailForwarding($domain->domain_name, $forwards);
        if ($success) {
            return back()->with('success', 'Email Forwarding updated successfully.');
        }

        return back()->with('error', 'Failed to update Email Forwarding via API.');
    }

    public function registerNameserver(Request $request, Domain $domain)
    {
        $request->validate([
            'nameserver' => 'required|string',
            'ip' => 'required|ip'
        ]);

        $success = $this->domainService->createNameserver($domain->domain_name, $request->nameserver, $request->ip);
        
        if ($success) {
            return back()->with('success', 'Private Nameserver registered successfully.');
        }

        return back()->with('error', 'Failed to register Nameserver via API.');
    }

    public function updateRegisteredNameserver(Request $request, Domain $domain)
    {
        $request->validate([
            'nameserver' => 'required|string',
            'old_ip' => 'required|ip',
            'new_ip' => 'required|ip'
        ]);

        $success = $this->domainService->updateNameserver($domain->domain_name, $request->nameserver, $request->old_ip, $request->new_ip);
        
        if ($success) {
            return back()->with('success', 'Private Nameserver IP updated successfully.');
        }

        return back()->with('error', 'Failed to update Nameserver IP via API.');
    }

    public function deleteRegisteredNameserver(Request $request, Domain $domain)
    {
        $request->validate([
            'nameserver' => 'required|string'
        ]);

        $success = $this->domainService->deleteNameserver($domain->domain_name, $request->nameserver);
        
        if ($success) {
            return back()->with('success', 'Private Nameserver deleted successfully.');
        }

        return back()->with('error', 'Failed to delete Nameserver via API.');
    }
}
