<?php

namespace App\Console\Commands;

use App\Models\Server;
use App\Models\Setting;
use App\Services\WhmProvisioningService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class ValidateStagingProviders extends Command
{
    protected $signature = 'deploy:validate-staging-providers
        {--require-credentials : Return a failure exit code when any required staging credential set is missing}
        {--run-read-checks : Run safe read-only provider API checks when credentials are configured}';

    protected $description = 'Validate staging WHM, registrar, and payment sandbox readiness without provider write mutations';

    private bool $hasPending = false;
    private bool $hasFailed = false;

    public function handle(WhmProvisioningService $whm): int
    {
        $this->info('Staging provider validation');
        $this->line('No provider write actions are performed by this command.');

        $this->validateWhm($whm);
        $this->validateRegistrar();
        $this->validatePayments();
        $this->printStagingCommands();

        if ($this->hasFailed) {
            $this->error('Overall status: FAILED read-only provider validation.');
            return Command::FAILURE;
        }

        if ($this->hasPending) {
            $this->warn('Overall status: PENDING external credentials.');
            return $this->option('require-credentials') ? Command::FAILURE : Command::SUCCESS;
        }

        $this->info('Overall status: READY for external staging drills. Manual write drills still must be run on non-production accounts.');

        return Command::SUCCESS;
    }

    private function validateWhm(WhmProvisioningService $whm): void
    {
        $server = $this->resolveWhmServer();

        if (!$server) {
            $this->pending('WHM/cPanel', 'Configure an active non-mock cPanel server with hostname, username, and encrypted API token.');
            return;
        }

        $this->ready('WHM/cPanel', "Credentials configured for {$server->hostname}.");

        if (!$this->option('run-read-checks')) {
            return;
        }

        $response = $whm->callWhmApi($server, 'listpkgs');

        if ((int) data_get($response, 'metadata.result', 0) === 1 && is_array(data_get($response, 'data.pkg'))) {
            $this->ready('WHM/cPanel read check', 'Package list retrieval succeeded.');
            return;
        }

        $this->failed('WHM/cPanel read check', data_get($response, 'metadata.reason', 'Package list retrieval failed.'));
    }

    private function resolveWhmServer(): ?Server
    {
        $server = Server::where('type', 'cpanel')->where('status', 'active')->first();

        if ($this->hasUsableWhmServer($server)) {
            return $server;
        }

        $host = $this->normalizeWhmHost($this->setting('whm_host') ?: env('WHM_HOST'));
        $username = $this->setting('whm_username') ?: env('WHM_USERNAME');
        $token = $this->setting('whm_token') ?: env('WHM_TOKEN');

        if (blank($host) || blank($username) || blank($token) || str_contains($host, 'mockhost')) {
            return null;
        }

        return new Server([
            'name' => 'Staging WHM',
            'hostname' => $host,
            'ip_address' => '127.0.0.1',
            'type' => 'cpanel',
            'username' => $username,
            'api_token' => Crypt::encryptString($token),
            'max_accounts' => 0,
            'active_accounts' => 0,
            'status' => 'active',
        ]);
    }

    private function hasUsableWhmServer(?Server $server): bool
    {
        return $server
            && filled($server->hostname)
            && filled($server->username)
            && filled($server->api_token)
            && !str_contains($server->hostname, 'mockhost');
    }

    private function normalizeWhmHost(?string $host): ?string
    {
        if (blank($host)) {
            return null;
        }

        $host = preg_replace('#^https?://#', '', rtrim($host, '/'));

        return explode(':', $host)[0];
    }

    private function validateRegistrar(): void
    {
        $registrar = $this->setting('default_registrar') ?: config('services.registrar.default', 'namecheap');
        $username = $this->setting('registrar_username') ?: config('services.registrar.username');
        $apiKey = $this->setting('registrar_api_key') ?: config('services.registrar.api_key');
        $sandbox = filter_var(config('services.registrar.sandbox', true), FILTER_VALIDATE_BOOL);

        if ($registrar !== 'namecheap') {
            $this->pending('Registrar', "Unsupported registrar '{$registrar}' for automated staging checks; document manual sandbox validation.");
            return;
        }

        if (blank($username) || blank($apiKey) || $username === 'dummy_user' || $apiKey === 'dummy_key') {
            $this->pending('Registrar', 'Configure Namecheap sandbox username/API key and keep REGISTRAR_SANDBOX=true.');
            return;
        }

        if (!$sandbox) {
            $this->pending('Registrar', 'REGISTRAR_SANDBOX must be true for staging validation.');
            return;
        }

        $this->ready('Registrar', 'Namecheap sandbox credentials are configured.');
    }

    private function validatePayments(): void
    {
        $stripeSecret = $this->setting('stripe_secret') ?: config('services.stripe.secret');
        $this->validatePaymentCredential(
            'Stripe',
            filled($stripeSecret) && str_starts_with((string) $stripeSecret, 'sk_test_'),
            'Configure STRIPE_SECRET with a Stripe test secret key beginning with sk_test_.'
        );

        $paypalMode = config('paypal.mode', 'sandbox');
        $paypalClientId = $this->setting('paypal_client_id') ?: config("paypal.{$paypalMode}.client_id");
        $paypalClientSecret = $this->setting('paypal_client_secret') ?: config("paypal.{$paypalMode}.client_secret");
        $this->validatePaymentCredential(
            'PayPal',
            $paypalMode === 'sandbox' && filled($paypalClientId) && filled($paypalClientSecret),
            'Configure PAYPAL_MODE=sandbox plus PAYPAL_SANDBOX_CLIENT_ID and PAYPAL_SANDBOX_CLIENT_SECRET.'
        );

        $jazzcashSandbox = filter_var(config('services.jazzcash.sandbox', true), FILTER_VALIDATE_BOOL);
        $this->validatePaymentCredential(
            'JazzCash',
            $jazzcashSandbox
                && filled(config('services.jazzcash.merchant_id'))
                && filled(config('services.jazzcash.password'))
                && filled(config('services.jazzcash.integrity_salt')),
            'Configure JAZZCASH_SANDBOX=true plus merchant ID, password, and integrity salt if JazzCash will be enabled.'
        );
    }

    private function validatePaymentCredential(string $provider, bool $configured, string $pendingMessage): void
    {
        if ($configured) {
            $this->ready($provider, 'Sandbox credentials are configured.');
            return;
        }

        $this->pending($provider, $pendingMessage);
    }

    private function printStagingCommands(): void
    {
        $this->newLine();
        $this->line('Exact staging commands after credentials are configured:');
        $this->line('/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials');
        $this->line('/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials --run-read-checks');
        $this->line('/usr/bin/php8.3 artisan whm:test');
        $this->line('/usr/bin/php8.3 artisan tld:sync-pricing');
        $this->line('/usr/bin/php8.3 artisan deploy:probe-queue --timeout=60');
        $this->line('/usr/bin/php8.3 artisan deploy:validate-staging-evidence');
    }

    private function ready(string $provider, string $message): void
    {
        $this->info("[READY] {$provider}: {$message}");
    }

    private function pending(string $provider, string $message): void
    {
        $this->hasPending = true;
        $this->warn("[PENDING] {$provider}: {$message}");
    }

    private function failed(string $provider, string $message): void
    {
        $this->hasFailed = true;
        $this->error("[FAILED] {$provider}: {$message}");
    }

    private function setting(string $key): ?string
    {
        return Setting::where('key', $key)->value('value');
    }
}
