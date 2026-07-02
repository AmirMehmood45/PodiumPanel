<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DomainRegistrationService
{
    protected $registrar;
    protected $apiKey;
    protected $apiUsername;
    protected $sandbox;

    public function __construct()
    {
        $this->registrar = \App\Models\Setting::where('key', 'default_registrar')->value('value') ?: env('DEFAULT_REGISTRAR', 'namecheap');
        $this->apiKey = \App\Models\Setting::where('key', 'registrar_api_key')->value('value') ?: env('REGISTRAR_API_KEY', 'dummy_key');
        $this->apiUsername = \App\Models\Setting::where('key', 'registrar_username')->value('value') ?: env('REGISTRAR_USERNAME', 'dummy_user');
        $this->sandbox = filter_var(env('REGISTRAR_SANDBOX', true), FILTER_VALIDATE_BOOL);
    }

    protected function hasRegistrarCredentials(): bool
    {
        return filled($this->apiKey)
            && filled($this->apiUsername)
            && $this->apiKey !== 'dummy_key'
            && $this->apiUsername !== 'dummy_user';
    }

    protected function canUseDummyRegistrar(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    protected function refuseUnconfiguredWrite(string $action, \App\Models\Domain $domain): bool
    {
        Log::error("Domain registrar API credentials missing. Refusing to {$action} {$domain->domain_name} outside local/testing.");

        return false;
    }

    protected function allowDummyWrite(string $action, string $domainName): bool
    {
        if ($this->hasRegistrarCredentials()) {
            return false;
        }

        if (!$this->canUseDummyRegistrar()) {
            Log::error("Domain registrar API credentials missing. Refusing to {$action} {$domainName} outside local/testing.");

            return false;
        }

        Log::warning("Domain Registrar API missing. Simulating successful {$action} for {$domainName}.");

        return true;
    }

    protected function callApi($command, $params = [])
    {
        $url = $this->sandbox 
            ? 'https://api.sandbox.namecheap.com/xml.response'
            : 'https://api.namecheap.com/xml.response';

        $baseParams = [
            'ApiUser' => $this->apiUsername,
            'ApiKey' => $this->apiKey,
            'UserName' => $this->apiUsername,
            'ClientIp' => request()->ip() ?? '127.0.0.1',
            'Command' => $command
        ];

        try {
            $response = Http::get($url, array_merge($baseParams, $params));
            if ($response->successful()) {
                $xml = simplexml_load_string($response->body());
                if (isset($xml->Errors->Error)) {
                    Log::error("Namecheap API Error: " . (string)$xml->Errors->Error);
                    return false;
                }
                return $xml->CommandResponse;
            }
        } catch (\Exception $e) {
            Log::error("Registrar API HTTP Error: " . $e->getMessage());
        }

        return false;
    }

    /**
     * Check if a domain is available for registration
     */
    public function checkAvailability($domain)
    {
        if ($this->apiKey === 'dummy_key') {
            // Mock fallback if unconfigured
            $takenDomains = ['google.com', 'example.com', 'test.com', 'whmcs.local'];
            return !in_array(strtolower($domain), $takenDomains);
        }

        $response = $this->callApi('namecheap.domains.check', ['DomainList' => $domain]);
        if ($response && isset($response->DomainCheckResult)) {
            return (string)$response->DomainCheckResult['Available'] === 'true';
        }
        return false;
    }

    /**
     * Register a new domain
     */
    public function registerDomain(\App\Models\Domain $domain, $years = 1)
    {
        Log::info("Attempting to register domain {$domain->domain_name} for {$years} years via {$this->registrar}");

        if (!$this->hasRegistrarCredentials()) {
            if (!$this->canUseDummyRegistrar()) {
                return $this->refuseUnconfiguredWrite('register domain', $domain);
            }

            Log::warning("Domain Registrar API missing. Simulating successful registration for {$domain->domain_name}.");
            $domain->update([
                'status' => 'active',
                'registrar' => $this->registrar,
                'registration_date' => now(),
                'expiry_date' => now()->addYears($years),
                'nameservers' => ['ns1.yourhost.com', 'ns2.yourhost.com']
            ]);
            return true;
        }

        $user = $domain->user;
        $params = [
            'DomainName' => $domain->domain_name,
            'Years' => $years,
            'RegistrantFirstName' => 'John', // Typically from user profile
            'RegistrantLastName' => 'Doe',
            'RegistrantAddress1' => '123 Fake St',
            'RegistrantCity' => 'Los Angeles',
            'RegistrantStateProvince' => 'CA',
            'RegistrantPostalCode' => '90001',
            'RegistrantCountry' => 'US',
            'RegistrantPhone' => '+1.5555555555',
            'RegistrantEmailAddress' => $user->email,
            'TechFirstName' => 'John', 'TechLastName' => 'Doe', 'TechAddress1' => '123 Fake St', 'TechCity' => 'Los Angeles', 'TechStateProvince' => 'CA', 'TechPostalCode' => '90001', 'TechCountry' => 'US', 'TechPhone' => '+1.5555555555', 'TechEmailAddress' => $user->email,
            'AdminFirstName' => 'John', 'AdminLastName' => 'Doe', 'AdminAddress1' => '123 Fake St', 'AdminCity' => 'Los Angeles', 'AdminStateProvince' => 'CA', 'AdminPostalCode' => '90001', 'AdminCountry' => 'US', 'AdminPhone' => '+1.5555555555', 'AdminEmailAddress' => $user->email,
            'AuxBillingFirstName' => 'John', 'AuxBillingLastName' => 'Doe', 'AuxBillingAddress1' => '123 Fake St', 'AuxBillingCity' => 'Los Angeles', 'AuxBillingStateProvince' => 'CA', 'AuxBillingPostalCode' => '90001', 'AuxBillingCountry' => 'US', 'AuxBillingPhone' => '+1.5555555555', 'AuxBillingEmailAddress' => $user->email,
        ];

        $response = $this->callApi('namecheap.domains.create', $params);

        if ($response && isset($response->DomainCreateResult)) {
            if ((string)$response->DomainCreateResult['Registered'] === 'true') {
                $domain->update([
                    'status' => 'active',
                    'registrar' => 'namecheap',
                    'registration_date' => now(),
                    'expiry_date' => now()->addYears($years),
                ]);
                return true;
            }
        }

        return false;
    }

    /**
     * Transfer a domain from another registrar
     */
    public function transferDomain(\App\Models\Domain $domain, $eppCode, $years = 1)
    {
        Log::info("Attempting to transfer domain {$domain->domain_name} via {$this->registrar}");

        if (!$this->hasRegistrarCredentials()) {
            if (!$this->canUseDummyRegistrar()) {
                return $this->refuseUnconfiguredWrite('transfer domain', $domain);
            }

            Log::warning("Domain Registrar API missing. Simulating successful transfer request for {$domain->domain_name}.");
            $domain->update([
                'status' => 'pending_transfer',
                'registrar' => $this->registrar,
            ]);
            return true;
        }

        $params = [
            'DomainName' => $domain->domain_name,
            'Years' => $years,
            'EPPCode' => $eppCode
        ];

        $response = $this->callApi('namecheap.domains.transfer.create', $params);

        if ($response && isset($response->DomainTransferCreateResult)) {
            if ((string)$response->DomainTransferCreateResult['Transfer'] === 'true') {
                $domain->update([
                    'status' => 'pending_transfer',
                    'registrar' => 'namecheap',
                ]);
                return true;
            }
        }
        return false;
    }

    public function getEppCode(\App\Models\Domain $domain): ?string
    {
        if (!$this->hasRegistrarCredentials()) {
            Log::error("Domain registrar API credentials missing. Refusing to generate placeholder EPP code for {$domain->domain_name}.");

            return null;
        }

        $response = $this->callApi('namecheap.domains.getInfo', [
            'DomainName' => $domain->domain_name,
        ]);

        if (!$response || !isset($response->DomainGetInfoResult)) {
            return null;
        }

        $result = $response->DomainGetInfoResult;
        $candidates = [
            $result->DomainDetails->DomainPassword ?? null,
            $result->DomainDetails->EPPCode ?? null,
            $result->DomainDetails->AuthCode ?? null,
            $result['DomainPassword'] ?? null,
            $result['EPPCode'] ?? null,
            $result['AuthCode'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            $code = trim((string) $candidate);

            if ($code !== '') {
                return $code;
            }
        }

        Log::error("Registrar did not return an EPP code for {$domain->domain_name}.");

        return null;
    }

    /**
     * Renew a domain
     */
    public function renewDomain(\App\Models\Domain $domain, $years = 1)
    {
        Log::info("Attempting to renew domain {$domain->domain_name} for {$years} years via {$this->registrar}");

        if (!$this->hasRegistrarCredentials()) {
            if (!$this->canUseDummyRegistrar()) {
                return $this->refuseUnconfiguredWrite('renew domain', $domain);
            }

            Log::warning("Domain Registrar API missing. Simulating successful renewal for {$domain->domain_name}.");
            $domain->update([
                'expiry_date' => \Carbon\Carbon::parse($domain->expiry_date ?? now())->addYears($years),
            ]);
            return true;
        }

        $params = [
            'DomainName' => $domain->domain_name,
            'Years' => $years,
        ];

        $response = $this->callApi('namecheap.domains.renew', $params);

        if ($response && isset($response->DomainRenewResult)) {
            if ((string)$response->DomainRenewResult['Renew'] === 'true') {
                $domain->update([
                    'expiry_date' => \Carbon\Carbon::parse($domain->expiry_date ?? now())->addYears($years),
                ]);
                return true;
            }
        }

        return false;
    }

    /**
     * Get TLD Pricing from Registrar
     */
    public function getRegistrarPricing()
    {
        if ($this->apiKey === 'dummy_key') {
            return [
                '.com' => ['register' => 9.58, 'renew' => 9.58, 'transfer' => 9.58],
                '.net' => ['register' => 11.98, 'renew' => 11.98, 'transfer' => 11.98],
                '.org' => ['register' => 12.98, 'renew' => 12.98, 'transfer' => 12.98],
            ];
        }

        $params = [
            'ProductType' => 'DOMAIN',
            'ActionName' => 'REGISTER,RENEW,TRANSFER',
        ];

        $response = $this->callApi('namecheap.users.getPricing', $params);
        $prices = [];

        if ($response && isset($response->UserGetPricingResult->ProductType->ProductCategory)) {
            foreach ($response->UserGetPricingResult->ProductType->ProductCategory as $category) {
                foreach ($category->Product as $product) {
                    $tld = '.' . (string)$product['Name'];
                    $prices[$tld] = [];
                    foreach ($product->Price as $price) {
                        $action = strtolower((string)$price['Action']);
                        $amount = (float)$price['Price'];
                        $prices[$tld][$action] = $amount;
                    }
                }
            }
        }

        return $prices;
    }

    /**
     * Get Nameservers
     */
    public function getNameservers($domainName)
    {
        if ($this->apiKey === 'dummy_key') return ['ns1.yourhost.com', 'ns2.yourhost.com'];

        list($sld, $tld) = explode('.', $domainName, 2);
        $response = $this->callApi('namecheap.domains.dns.getList', ['SLD' => $sld, 'TLD' => $tld]);
        
        $nameservers = [];
        if ($response && isset($response->DomainDNSGetListResult->Nameserver)) {
            foreach ($response->DomainDNSGetListResult->Nameserver as $ns) {
                $nameservers[] = (string)$ns;
            }
        }
        return $nameservers;
    }

    /**
     * Set Nameservers
     */
    public function setNameservers($domainName, array $nameservers)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('set nameservers', $domainName);
        }

        list($sld, $tld) = explode('.', $domainName, 2);
        $response = $this->callApi('namecheap.domains.dns.setCustom', [
            'SLD' => $sld,
            'TLD' => $tld,
            'Nameservers' => implode(',', $nameservers)
        ]);

        if ($response && isset($response->DomainDNSSetCustomResult)) {
            return (string)$response->DomainDNSSetCustomResult['Updated'] === 'true';
        }
        return false;
    }

    /**
     * Get Advanced DNS Records (Hosts)
     */
    public function getDnsRecords($domainName)
    {
        if ($this->apiKey === 'dummy_key') {
            return [
                ['Type' => 'A', 'Name' => '@', 'Address' => '192.168.1.1', 'MXPref' => '10', 'TTL' => '1800'],
                ['Type' => 'CNAME', 'Name' => 'www', 'Address' => 'parkingpage.namecheap.com.', 'MXPref' => '10', 'TTL' => '1800']
            ];
        }

        list($sld, $tld) = explode('.', $domainName, 2);
        $response = $this->callApi('namecheap.domains.dns.getHosts', ['SLD' => $sld, 'TLD' => $tld]);
        
        $records = [];
        if ($response && isset($response->DomainDNSGetHostsResult->host)) {
            foreach ($response->DomainDNSGetHostsResult->host as $host) {
                $records[] = [
                    'HostId'  => (string)$host['HostId'],
                    'Name'    => (string)$host['Name'],
                    'Type'    => (string)$host['Type'],
                    'Address' => (string)$host['Address'],
                    'MXPref'  => (string)$host['MXPref'],
                    'TTL'     => (string)$host['TTL']
                ];
            }
        }
        return $records;
    }

    /**
     * Set Advanced DNS Records (Hosts)
     */
    public function setDnsRecords($domainName, array $records)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('set DNS records', $domainName);
        }

        list($sld, $tld) = explode('.', $domainName, 2);
        
        $params = [
            'SLD' => $sld,
            'TLD' => $tld
        ];

        // Namecheap expects HostNameN, RecordTypeN, AddressN, MXPrefN, TTLN
        foreach ($records as $index => $record) {
            $i = $index + 1;
            $params["HostName{$i}"] = $record['Name'];
            $params["RecordType{$i}"] = $record['Type'];
            $params["Address{$i}"] = $record['Address'];
            if (isset($record['MXPref']) && $record['MXPref'] !== '') {
                $params["MXPref{$i}"] = $record['MXPref'];
            }
            if (isset($record['TTL']) && $record['TTL'] !== '') {
                $params["TTL{$i}"] = $record['TTL'];
            }
        }

        $response = $this->callApi('namecheap.domains.dns.setHosts', $params);

        if ($response && isset($response->DomainDNSSetHostsResult)) {
            return (string)$response->DomainDNSSetHostsResult['IsSuccess'] === 'true';
        }
        return false;
    }

    /**
     * Sync Domain Info (Expiry, Status)
     */
    public function syncDomainInfo(\App\Models\Domain $domain)
    {
        if ($this->apiKey === 'dummy_key') return;

        $response = $this->callApi('namecheap.domains.getInfo', ['DomainName' => $domain->domain_name]);
        if ($response && isset($response->DomainGetInfoResult)) {
            $status = (string)$response->DomainGetInfoResult['Status'];
            $expiry = (string)$response->DomainGetInfoResult->DomainDetails->ExpiredDate;
            
            $localStatus = $domain->status;
            if ($status === 'Ok' || str_contains(strtolower($status), 'active')) {
                $localStatus = 'active';
            } elseif (str_contains(strtolower($status), 'expired')) {
                $localStatus = 'expired';
            }

            // In a real Namecheap response, IsLocked and Whoisguard status are typically present
            $isLocked = isset($response->DomainGetInfoResult['IsLocked']) && (string)$response->DomainGetInfoResult['IsLocked'] === 'true';
            $isPrivacy = isset($response->DomainGetInfoResult->Whoisguard) && (string)$response->DomainGetInfoResult->Whoisguard->Enabled === 'true';

            $domain->update([
                'status' => $localStatus,
                'expiry_date' => \Carbon\Carbon::parse($expiry),
                'registrar_lock' => $isLocked,
                'privacy_protection' => $isPrivacy,
            ]);
        }
    }

    /**
     * Toggle Registrar Lock
     */
    public function toggleRegistrarLock($domainName, $lockStatus)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite($lockStatus ? 'lock domain' : 'unlock domain', $domainName);
        }

        $response = $this->callApi('namecheap.domains.setRegistrarLock', [
            'DomainName' => $domainName,
            'LockAction' => $lockStatus ? 'LOCK' : 'UNLOCK'
        ]);

        return $response !== false;
    }

    /**
     * Toggle Privacy Protection (WHOIS Guard)
     */
    public function togglePrivacyProtection($domainName, $enable)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite($enable ? 'enable WHOIS privacy' : 'disable WHOIS privacy', $domainName);
        }

        // In Namecheap, privacy uses the whoisguard API
        // For simplicity we use the legacy enable/disable or dummy
        $command = $enable ? 'namecheap.whoisguard.enable' : 'namecheap.whoisguard.disable';
        
        // Fetch WhoisguardID first
        $info = $this->callApi('namecheap.domains.getInfo', ['DomainName' => $domainName]);
        $whoisguardId = null;
        if ($info && isset($info->DomainGetInfoResult->Whoisguard)) {
            $whoisguardId = (string)$info->DomainGetInfoResult->Whoisguard->ID;
        }

        if (!$whoisguardId) return false;

        $response = $this->callApi($command, [
            'WhoisguardID' => $whoisguardId,
            'ForwardedToEmail' => 'admin@yourdomain.com' // Usually required for enable
        ]);

        return $response !== false;
    }

    /**
     * Premium DNS must not be represented as active locally until the registrar
     * confirms purchase or activation. No supported provider API is wired yet.
     */
    public function setPremiumDns(\App\Models\Domain $domain, bool $enable): bool
    {
        Log::warning('Premium DNS change refused without registrar provider confirmation.', [
            'domain' => $domain->domain_name,
            'requested_state' => $enable,
            'registrar' => $domain->registrar ?: $this->registrar,
        ]);

        return false;
    }

    /**
     * Get WHOIS Contacts
     */
    public function getContacts($domainName)
    {
        if ($this->apiKey === 'dummy_key') {
            return [
                'Registrant' => [
                    'FirstName' => 'Master',
                    'LastName' => 'Admin',
                    'Address1' => '123 Fake St',
                    'City' => 'Los Angeles',
                    'StateProvince' => 'CA',
                    'PostalCode' => '90001',
                    'Country' => 'US',
                    'Phone' => '+1.5555555555',
                    'EmailAddress' => 'admin@admin.com',
                ]
            ];
        }

        $response = $this->callApi('namecheap.domains.getContacts', ['DomainName' => $domainName]);
        
        $contacts = [];
        if ($response && isset($response->DomainContactsResult)) {
            $types = ['Registrant', 'Tech', 'Admin', 'AuxBilling'];
            foreach ($types as $type) {
                if (isset($response->DomainContactsResult->{$type})) {
                    $node = $response->DomainContactsResult->{$type};
                    $contacts[$type] = [
                        'FirstName' => (string)$node->FirstName,
                        'LastName' => (string)$node->LastName,
                        'Address1' => (string)$node->Address1,
                        'City' => (string)$node->City,
                        'StateProvince' => (string)$node->StateProvince,
                        'PostalCode' => (string)$node->PostalCode,
                        'Country' => (string)$node->Country,
                        'Phone' => (string)$node->Phone,
                        'EmailAddress' => (string)$node->EmailAddress,
                    ];
                }
            }
        }
        return $contacts;
    }

    /**
     * Set WHOIS Contacts
     */
    public function setContacts($domainName, array $contactData)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('set WHOIS contacts', $domainName);
        }

        $params = ['DomainName' => $domainName];
        $types = ['Registrant', 'Tech', 'Admin', 'AuxBilling'];
        
        foreach ($types as $type) {
            // If contactData doesn't have all types, we fallback to Registrant or empty
            $data = $contactData[$type] ?? $contactData['Registrant'] ?? [];
            foreach ($data as $key => $value) {
                $params[$type . $key] = $value;
            }
        }

        $response = $this->callApi('namecheap.domains.setContacts', $params);
        return $response !== false;
    }

    /**
     * Get Email Forwarding
     */
    public function getEmailForwarding($domainName)
    {
        if ($this->apiKey === 'dummy_key') {
            return [
                ['MailBox' => 'hello', 'ForwardTo' => 'admin@gmail.com']
            ];
        }

        $response = $this->callApi('namecheap.domains.dns.getEmailForwarding', ['DomainName' => $domainName]);
        $forwards = [];
        
        if ($response && isset($response->DomainDNSGetEmailForwardingResult->Forward)) {
            $nodes = $response->DomainDNSGetEmailForwardingResult->Forward;
            if (!is_array($nodes) && !($nodes instanceof \Traversable)) {
                $nodes = [$nodes];
            }
            foreach ($nodes as $node) {
                $forwards[] = [
                    'MailBox' => (string)$node['mailbox'],
                    'ForwardTo' => (string)$node
                ];
            }
        }
        return $forwards;
    }

    /**
     * Set Email Forwarding
     */
    public function setEmailForwarding($domainName, array $forwards)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('set email forwarding', $domainName);
        }

        $params = ['DomainName' => $domainName];
        $i = 1;
        foreach ($forwards as $forward) {
            if (!empty($forward['MailBox']) && !empty($forward['ForwardTo'])) {
                $params["MailBox{$i}"] = $forward['MailBox'];
                $params["ForwardTo{$i}"] = $forward['ForwardTo'];
                $i++;
            }
        }

        $response = $this->callApi('namecheap.domains.dns.setEmailForwarding', $params);
        return $response !== false;
    }

    /**
     * Get TLD Pricing
     */
    public function getPricing()
    {
        return \App\Models\TldPricing::where('is_active', true)
            ->orderBy('extension')
            ->get()
            ->mapWithKeys(fn (\App\Models\TldPricing $pricing) => [
                strtolower($pricing->extension) => [
                    'register' => (float) $pricing->register_price,
                    'renew' => (float) $pricing->renew_price,
                    'transfer' => (float) $pricing->transfer_price,
                ],
            ]);
    }

    /**
     * Create Registered Nameserver (Private Nameserver)
     */
    public function createNameserver($domainName, $nameserver, $ip)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('create private nameserver', $domainName);
        }
        
        $response = $this->callApi('namecheap.domains.ns.create', [
            'DomainName' => $domainName,
            'Nameserver' => $nameserver,
            'IP' => $ip
        ]);
        return $response !== false;
    }

    /**
     * Delete Registered Nameserver
     */
    public function deleteNameserver($domainName, $nameserver)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('delete private nameserver', $domainName);
        }
        
        $response = $this->callApi('namecheap.domains.ns.delete', [
            'DomainName' => $domainName,
            'Nameserver' => $nameserver
        ]);
        return $response !== false;
    }

    /**
     * Update Registered Nameserver IP
     */
    public function updateNameserver($domainName, $nameserver, $oldIp, $newIp)
    {
        if (!$this->hasRegistrarCredentials()) {
            return $this->allowDummyWrite('update private nameserver', $domainName);
        }
        
        $response = $this->callApi('namecheap.domains.ns.update', [
            'DomainName' => $domainName,
            'Nameserver' => $nameserver,
            'OldIP' => $oldIp,
            'IP' => $newIp
        ]);
        return $response !== false;
    }
}
