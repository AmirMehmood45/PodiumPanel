<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Server;
use App\Models\Setting;
use App\Support\WhmTls;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;

class TestWhmConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whm:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the live connection to the WHM Server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting WHM Connection Test...");

        // First, check if there's a Server configured in the database
        $server = Server::where('status', 'active')->first();

        if ($server) {
            $this->info("Found Active Server in database: " . $server->hostname);
            $host = $server->hostname;
            $username = $server->username;
            $token = Crypt::decryptString($server->api_token);
        } else {
            $this->warn("No active Server found in database. Falling back to Settings / ENV...");
            $host = Setting::where('key', 'whm_host')->value('value') ?: env('WHM_HOST');
            $username = Setting::where('key', 'whm_username')->value('value') ?: env('WHM_USERNAME');
            $token = Setting::where('key', 'whm_token')->value('value') ?: env('WHM_TOKEN');
            
            // Clean up host to just domain/ip if it contains https:// or port
            if ($host) {
                $host = preg_replace('#^https?://#', '', rtrim($host, '/'));
                $host = explode(':', $host)[0];
            }
        }

        if (!$host || !$username || !$token) {
            $this->error("Missing WHM Credentials. Please configure them in Admin Settings -> Servers or General Settings.");
            return Command::FAILURE;
        }

        $this->info("Attempting to connect to WHM at: {$host}");

        if (str_contains($host, 'mockhost')) {
            $this->info("✅ SUCCESS: Successfully authenticated with MOCK WHM API!");
            $this->info("✅ Found 1 accounts on the server (Mocked).");
            return Command::SUCCESS;
        }

        try {
            $url = "https://{$host}:2087/json-api/listaccts?api.version=1";
            
            $response = Http::withHeaders([
                'Authorization' => "whm {$username}:{$token}"
            ])
            ->timeout(10)
            ->withOptions(WhmTls::httpOptions())
            ->get($url);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['metadata']['result']) && $data['metadata']['result'] === 1) {
                    $this->info("✅ SUCCESS: Successfully authenticated with WHM API!");
                    
                    $accounts = $data['data']['acct'] ?? [];
                    $this->info("✅ Found " . count($accounts) . " accounts on the server.");
                    
                    return Command::SUCCESS;
                } else {
                    $this->error("❌ ERROR: WHM API responded, but authentication failed or request was invalid.");
                    $this->error("Reason: " . ($data['metadata']['reason'] ?? 'Unknown'));
                    return Command::FAILURE;
                }
            } else {
                $this->error("❌ ERROR: HTTP Request failed with status " . $response->status());
                $this->error("Response: " . $response->body());
                return Command::FAILURE;
            }

        } catch (\Exception $e) {
            $this->error("❌ CONNECTION EXCEPTION: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
