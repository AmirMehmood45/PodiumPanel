<?php

namespace Tests\Feature;

use App\Contracts\RegistrarProvider;
use App\Models\Domain;
use App\Models\User;
use App\Services\DomainRegistrationService;
use App\Services\Registrars\ManualRegistrarProvider;
use App\Services\Registrars\RegistrarRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarProviderRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_namecheap_provider_is_registered_as_the_current_implemented_registrar(): void
    {
        $registry = app(RegistrarRegistry::class);

        $this->assertTrue($registry->supports('namecheap'));
        $this->assertSame('namecheap', $registry->driver('namecheap'));
        $this->assertSame(DomainRegistrationService::class, $registry->provider('namecheap')['service']);
        $this->assertInstanceOf(RegistrarProvider::class, app(DomainRegistrationService::class));
    }

    public function test_manual_registrar_provider_is_registered_as_fail_closed_adapter(): void
    {
        $registry = app(RegistrarRegistry::class);

        $this->assertTrue($registry->supports('manual'));
        $this->assertSame('manual', $registry->driver('manual'));
        $this->assertSame(ManualRegistrarProvider::class, $registry->provider('manual')['service']);
        $this->assertSame([], $registry->provider('manual')['write_operations']);

        $provider = app(ManualRegistrarProvider::class);
        $domain = Domain::create([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'manual-provider.test',
            'status' => 'pending',
            'registrar' => 'manual',
            'registration_date' => null,
            'expiry_date' => null,
        ]);

        $this->assertInstanceOf(RegistrarProvider::class, $provider);
        $this->assertFalse($provider->checkAvailability($domain->domain_name));
        $this->assertFalse($provider->registerDomain($domain, 1));
        $this->assertFalse($provider->transferDomain($domain, 'EPP-CODE', 1));
        $this->assertFalse($provider->renewDomain($domain, 1));
        $this->assertFalse($provider->syncDomainInfo($domain));
        $this->assertFalse($provider->syncTransferStatus($domain));

        $domain->refresh();

        $this->assertSame('pending', $domain->status);
        $this->assertNull($domain->registration_date);
        $this->assertNull($domain->expiry_date);
    }

    public function test_registrar_registry_supports_documented_extension_entries(): void
    {
        config([
            'registrars.providers.example' => [
                'driver' => 'example',
                'service' => 'Vendor\\ExampleRegistrar',
                'sandbox_supported' => true,
                'write_operations' => ['register', 'transfer', 'renew'],
            ],
        ]);

        $registry = app(RegistrarRegistry::class);

        $this->assertTrue($registry->supports('example'));
        $this->assertSame('example', $registry->driver('example'));
        $this->assertContains('example', $registry->keys());
    }
}
