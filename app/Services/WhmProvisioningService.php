<?php

namespace App\Services;

use App\Models\Server;
use App\Models\ClientService;
use App\Models\Product;
use App\Support\WhmTls;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class WhmProvisioningService
{
    /**
     * Provision a new account.
     * Selects the best server dynamically if one isn't assigned.
     */
    public function provisionAccount(ClientService $service)
    {
        if (!$service->server_id) {
            $server = $this->getAvailableServer();
            if (!$server) {
                Log::error('Provisioning failed: No available servers found for service #' . $service->id);
                return false;
            }
            $service->update(['server_id' => $server->id]);
        } else {
            $server = $service->server;
        }

        // Generate username and password
        $username = $this->generateUsername($service->domain);
        $password = \Str::random(16);

        // Fetch package from product
        $package = $service->product->whm_package ?? $service->product->name;

        // Send WHM API Request
        $response = $this->callWhmApi($server, 'createacct', [
            'username' => $username,
            'domain' => $service->domain,
            'password' => $password,
            'contactemail' => $service->user->email,
            'plan' => $package,
        ]);

        if ($response['metadata']['result'] === 1) {
            $service->update([
                'username' => $username,
                'password' => Crypt::encryptString($password),
                'status' => 'active',
            ]);
            
            $server->increment('active_accounts');
            
            // Note: In an event-driven system, we would fire an event here
            // to send the Welcome Email with credentials to the user.
            
            return true;
        }

        Log::error('WHM API Error (createacct): ' . $response['metadata']['reason']);
        return false;
    }

    public function suspendAccount(ClientService $service, $reason = 'Overdue Invoice')
    {
        if (!$service->server || !$service->username) return false;

        $response = $this->callWhmApi($service->server, 'suspendacct', [
            'user' => $service->username,
            'reason' => $reason
        ]);

        if ($response['metadata']['result'] === 1) {
            $service->update(['status' => 'suspended']);
            return true;
        }

        Log::error('WHM API Error (suspendacct): ' . $response['metadata']['reason']);
        return false;
    }

    public function unsuspendAccount(ClientService $service)
    {
        if (!$service->server || !$service->username) return false;

        $response = $this->callWhmApi($service->server, 'unsuspendacct', [
            'user' => $service->username
        ]);

        if ($response['metadata']['result'] === 1) {
            $service->update(['status' => 'active']);
            return true;
        }

        Log::error('WHM API Error (unsuspendacct): ' . $response['metadata']['reason']);
        return false;
    }

    public function terminateAccount(ClientService $service)
    {
        if (!$service->server || !$service->username) return false;

        $response = $this->callWhmApi($service->server, 'removeacct', [
            'user' => $service->username
        ]);

        if ($response['metadata']['result'] === 1) {
            $service->update(['status' => 'terminated']);
            $service->server->decrement('active_accounts');
            return true;
        }

        Log::error('WHM API Error (removeacct): ' . $response['metadata']['reason']);
        return false;
    }

    public function changePackage(ClientService $service, Product $product)
    {
        if (!$service->server || !$service->username) return false;

        $package = $product->whm_package ?? $product->name;

        $response = $this->callWhmApi($service->server, 'changepackage', [
            'user' => $service->username,
            'pkg' => $package,
        ]);

        if (($response['metadata']['result'] ?? 0) === 1) {
            return true;
        }

        Log::error('WHM API Error (changepackage): ' . ($response['metadata']['reason'] ?? 'Unknown error'));
        return false;
    }

    /**
     * Whitelist an IP address in cPHulk
     */
    public function whitelistIp(Server $server, string $ip)
    {
        $response = $this->callWhmApi($server, 'add_login_security_record', [
            'ip' => $ip,
            'record_type' => 'whitelist',
            'comment' => 'Whitelisted via Client Area'
        ]);

        if (isset($response['metadata']['result']) && $response['metadata']['result'] === 1) {
            return true;
        }

        Log::error('WHM API Error (add_login_security_record): ' . ($response['metadata']['reason'] ?? 'Unknown error'));
        return false;
    }

    /**
     * Check if an IP address is blacklisted in cPHulk
     */
    public function isIpBlacklisted(Server $server, string $ip)
    {
        $response = $this->callWhmApi($server, 'read_login_security_records', [
            'list_name' => 'black'
        ]);

        if (isset($response['data']['records'])) {
            foreach ($response['data']['records'] as $record) {
                $recordIp = $record['IP'] ?? $record['ip'] ?? null;

                if ($recordIp === $ip) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Blacklist an IP address in cPHulk
     */
    public function blacklistIp(Server $server, string $ip, string $comment = 'Blacklisted via Client Area')
    {
        $response = $this->callWhmApi($server, 'add_login_security_record', [
            'ip'          => $ip,
            'record_type' => 'blacklist',
            'comment'     => $comment,
        ]);

        if (isset($response['metadata']['result']) && $response['metadata']['result'] === 1) {
            return true;
        }

        Log::error('WHM API Error (add_login_security_record blacklist): ' . ($response['metadata']['reason'] ?? 'Unknown error'));
        return false;
    }

    /**
     * Remove an IP from a cPHulk whitelist or blacklist
     *
     * @param string $listName  'white' or 'black'
     */
    public function removeIpFromList(Server $server, string $ip, string $listName = 'white')
    {
        $response = $this->callWhmApi($server, 'delete_login_security_record', [
            'ip'        => $ip,
            'list_name' => $listName,
        ]);

        if (isset($response['metadata']['result']) && $response['metadata']['result'] === 1) {
            return true;
        }

        Log::error('WHM API Error (delete_login_security_record): ' . ($response['metadata']['reason'] ?? 'Unknown error'));
        return false;
    }

    /**
     * Get both whitelist and blacklist records from cPHulk
     */
    public function getCphulkLists(Server $server): array
    {
        $whiteResponse = $this->callWhmApi($server, 'read_login_security_records', ['list_name' => 'white']);
        $blackResponse = $this->callWhmApi($server, 'read_login_security_records', ['list_name' => 'black']);

        return [
            'whitelist' => $whiteResponse['data']['records'] ?? [],
            'blacklist' => $blackResponse['data']['records'] ?? [],
        ];
    }

    /**
     * Get real-time account usage and summary. 
     * Uses Redis caching to prevent WHM API rate limits.
     */
    public function getAccountSummary(ClientService $service)
    {
        if (!$service->server || !$service->username) return null;

        $cacheKey = "whm_acct_{$service->id}_{$service->username}";
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function() use ($service) {
            $response = $this->callWhmApi($service->server, 'accountsummary', [
                'user' => $service->username
            ]);

            if (isset($response['data']['acct'][0])) {
                return $response['data']['acct'][0];
            }

            return null;
        });
    }

    /**
     * Get list of packages from WHM server
     */
    public function listPackages(Server $server)
    {
        $response = $this->callWhmApi($server, 'listpkgs');
        
        if (isset($response['data']['pkg'])) {
            return $response['data']['pkg']; // Returns array of packages with details
        }
        
        return [];
    }

    /**
     * Get list of all accounts from WHM server
     */
    public function listAccounts(Server $server)
    {
        $response = $this->callWhmApi($server, 'listaccts');
        
        if (isset($response['data']['acct'])) {
            return $response['data']['acct'];
        }
        
        return [];
    }

    /**
     * Find the server with the most available capacity
     */
    protected function getAvailableServer()
    {
        return Server::where('status', 'active')
            ->orderByRaw('(max_accounts - active_accounts) DESC')
            ->first();
    }

    protected function generateUsername($domain)
    {
        // Strip everything but letters and numbers
        $clean = preg_replace('/[^a-zA-Z0-9]/', '', strtolower(explode('.', $domain)[0]));
        // cPanel usernames are max 16 chars
        return substr($clean, 0, 10) . rand(100, 999);
    }

    public function callWhmApi(Server $server, $function, $params = [])
    {
        // Mock WHM API for local testing environment
        if (str_contains($server->hostname, 'mockhost')) {
            Log::info("Mock WHM API Call: {$function}", $params);
            if ($function === 'create_user_session') {
                return ['metadata' => ['result' => 1], 'data' => ['url' => 'https://mockhost.local:2083/login']];
            }
            if ($function === 'listaccts') {
                return ['metadata' => ['result' => 1], 'data' => ['acct' => [
                    ['user' => 'mockuser1', 'domain' => 'mockhost1.local', 'plan' => 'starter_plan', 'email' => 'client@example.com', 'suspended' => 0],
                    ['user' => 'mockuser2', 'domain' => 'mockhost2.local', 'plan' => 'pro_plan', 'email' => 'client2@example.com', 'suspended' => 1]
                ]]];
            }
            if ($function === 'listpkgs') {
                return ['metadata' => ['result' => 1], 'data' => ['pkg' => [
                    ['name' => 'default'],
                    ['name' => 'starter_plan'],
                    ['name' => 'pro_plan'],
                    ['name' => 'enterprise_plan']
                ]]];
            }
            if ($function === 'read_login_security_records') {
                $listName = $params['list_name'] ?? 'white';
                if ($listName === 'white') {
                    return ['metadata' => ['result' => 1], 'data' => ['records' => [
                        ['IP' => '192.168.1.100', 'LOGINTIME' => date('Y-m-d H:i:s'), 'EXPIRETIME' => 'Never', 'COMMENT' => 'Test whitelist entry'],
                        ['IP' => '10.0.0.50',    'LOGINTIME' => date('Y-m-d H:i:s'), 'EXPIRETIME' => 'Never', 'COMMENT' => 'Office IP'],
                    ]]];
                } else {
                    return ['metadata' => ['result' => 1], 'data' => ['records' => [
                        ['IP' => '1.2.3.4', 'LOGINTIME' => date('Y-m-d H:i:s'), 'EXPIRETIME' => 'Never', 'COMMENT' => 'Blocked attacker'],
                    ]]];
                }
            }
            if ($function === 'add_login_security_record' || $function === 'delete_login_security_record') {
                return ['metadata' => ['result' => 1, 'reason' => 'OK']];
            }
            return ['metadata' => ['result' => 1]];
        }

        try {
            $token = Crypt::decryptString($server->api_token);
            $url = "https://{$server->hostname}:2087/json-api/{$function}?api.version=1";
            
            $response = Http::withHeaders([
                'Authorization' => "whm {$server->username}:{$token}"
            ])
            ->timeout(10)
            ->withOptions(WhmTls::httpOptions())
            ->get($url, $params);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WHM API Exception: ' . $e->getMessage());
            return ['metadata' => ['result' => 0, 'reason' => 'Connection failed: ' . $e->getMessage()]];
        }
    }

    public function getSsoUrl(ClientService $service, $serviceType = 'cpaneld')
    {
        if (!$service->server || !$service->username) return false;

        $response = $this->callWhmApi($service->server, 'create_user_session', [
            'api.version' => 1,
            'user' => $service->username,
            'service' => $serviceType // cpaneld, webmaild, whmd
        ]);

        if (isset($response['data']['url'])) {
            return $response['data']['url'];
        }

        Log::error('WHM API Error (create_user_session): ' . ($response['metadata']['reason'] ?? 'Unknown error'));
        return false;
    }
}
