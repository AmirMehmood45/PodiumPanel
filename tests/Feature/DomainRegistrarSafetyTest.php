<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\User;
use App\Services\DomainRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DomainRegistrarSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if ($this->app) {
            $this->setApplicationEnvironment('testing');
        }

        parent::tearDown();
    }

    public function test_admin_renewal_failure_does_not_update_local_expiry_date(): void
    {
        $admin = $this->createAdmin();
        $domain = $this->createDomain([
            'status' => 'active',
            'expiry_date' => '2026-07-01',
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('renewDomain')
            ->once()
            ->with(
                Mockery::on(fn (Domain $value) => $value->id === $domain->id),
                1
            )
            ->andReturnFalse();

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($admin)
            ->from(route('admin.domains.show', $domain))
            ->post(route('admin.domains.renew', $domain))
            ->assertRedirect(route('admin.domains.show', $domain))
            ->assertSessionHas('error', 'Domain renewal failed at the registrar. Local expiry date was not changed.');

        $this->assertSame('2026-07-01', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_dummy_registration_is_allowed_in_testing_environment(): void
    {
        $this->setApplicationEnvironment('testing');
        $domain = $this->createDomain(['status' => 'pending']);

        $result = (new DomainRegistrationService())->registerDomain($domain, 2);

        $domain->refresh();

        $this->assertTrue($result);
        $this->assertSame('active', $domain->status);
        $this->assertNotNull($domain->registration_date);
        $this->assertNotNull($domain->expiry_date);
    }

    public function test_dummy_registration_fails_closed_in_production_environment(): void
    {
        $this->setApplicationEnvironment('production');
        $domain = $this->createDomain(['status' => 'pending']);

        $result = (new DomainRegistrationService())->registerDomain($domain, 1);

        $domain->refresh();

        $this->assertFalse($result);
        $this->assertSame('pending', $domain->status);
        $this->assertNull($domain->registrar);
        $this->assertNull($domain->registration_date);
        $this->assertNull($domain->expiry_date);
    }

    public function test_dummy_transfer_fails_closed_in_production_environment(): void
    {
        $this->setApplicationEnvironment('production');
        $domain = $this->createDomain(['status' => 'pending_transfer']);

        $result = (new DomainRegistrationService())->transferDomain($domain, 'EPP-CODE', 1);

        $domain->refresh();

        $this->assertFalse($result);
        $this->assertSame('pending_transfer', $domain->status);
        $this->assertNull($domain->registrar);
    }

    public function test_dummy_renewal_fails_closed_in_production_environment(): void
    {
        $this->setApplicationEnvironment('production');
        $domain = $this->createDomain([
            'status' => 'active',
            'expiry_date' => '2026-07-01',
        ]);

        $result = (new DomainRegistrationService())->renewDomain($domain, 1);

        $this->assertFalse($result);
        $this->assertSame('2026-07-01', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_auxiliary_registrar_writes_fail_closed_with_dummy_credentials_in_production(): void
    {
        $this->setApplicationEnvironment('production');

        $service = new DomainRegistrationService();

        $this->assertFalse($service->setNameservers('example.test', ['ns1.example.test', 'ns2.example.test']));
        $this->assertFalse($service->setDnsRecords('example.test', [[
            'Name' => '@',
            'Type' => 'A',
            'Address' => '192.0.2.10',
        ]]));
        $this->assertFalse($service->toggleRegistrarLock('example.test', true));
        $this->assertFalse($service->togglePrivacyProtection('example.test', true));
        $this->assertFalse($service->setContacts('example.test', ['Registrant' => ['FirstName' => 'Test']]));
        $this->assertFalse($service->setEmailForwarding('example.test', [[
            'MailBox' => 'hello',
            'ForwardTo' => 'client@example.test',
        ]]));
        $this->assertFalse($service->createNameserver('example.test', 'ns1.example.test', '192.0.2.10'));
        $this->assertFalse($service->updateNameserver('example.test', 'ns1.example.test', '192.0.2.10', '192.0.2.11'));
        $this->assertFalse($service->deleteNameserver('example.test', 'ns1.example.test'));
    }

    public function test_auxiliary_registrar_writes_can_simulate_success_in_testing_environment(): void
    {
        $this->setApplicationEnvironment('testing');

        $service = new DomainRegistrationService();

        $this->assertTrue($service->setNameservers('example.test', ['ns1.example.test', 'ns2.example.test']));
        $this->assertTrue($service->setDnsRecords('example.test', [[
            'Name' => '@',
            'Type' => 'A',
            'Address' => '192.0.2.10',
        ]]));
        $this->assertTrue($service->toggleRegistrarLock('example.test', true));
        $this->assertTrue($service->togglePrivacyProtection('example.test', true));
        $this->assertTrue($service->setContacts('example.test', ['Registrant' => ['FirstName' => 'Test']]));
        $this->assertTrue($service->setEmailForwarding('example.test', [[
            'MailBox' => 'hello',
            'ForwardTo' => 'client@example.test',
        ]]));
        $this->assertTrue($service->createNameserver('example.test', 'ns1.example.test', '192.0.2.10'));
        $this->assertTrue($service->updateNameserver('example.test', 'ns1.example.test', '192.0.2.10', '192.0.2.11'));
        $this->assertTrue($service->deleteNameserver('example.test', 'ns1.example.test'));
    }

    public function test_admin_lock_and_privacy_do_not_mutate_local_state_when_dummy_credentials_fail(): void
    {
        $this->setApplicationEnvironment('production');

        $admin = $this->createAdmin();
        $domain = $this->createDomain([
            'status' => 'active',
            'registrar_lock' => false,
            'privacy_protection' => false,
        ]);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->put(route('admin.domains.lock.toggle', $domain), [
                '_token' => 'test-token',
                'registrar_lock' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Failed to update Registrar Lock status via API.');

        $this->assertFalse($domain->fresh()->registrar_lock);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->put(route('admin.domains.privacy.toggle', $domain), ['_token' => 'test-token'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Failed to update WHOIS Privacy via API.');

        $this->assertFalse($domain->fresh()->privacy_protection);
    }

    public function test_client_nameserver_update_does_not_report_success_with_dummy_credentials_in_production(): void
    {
        $this->setApplicationEnvironment('production');

        $client = User::factory()->create();
        $domain = $this->createDomain([
            'user_id' => $client->id,
            'status' => 'active',
        ]);

        $this->actingAs($client)
            ->withSession(['_token' => 'test-token'])
            ->put(route('client.domains.dns.update', $domain), [
                '_token' => 'test-token',
                'ns1' => 'ns1.example.test',
                'ns2' => 'ns2.example.test',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Failed to update nameservers via API.');
    }

    public function test_admin_epp_request_does_not_generate_placeholder_code_with_dummy_credentials(): void
    {
        $this->setApplicationEnvironment('production');

        $admin = $this->createAdmin();
        $domain = $this->createDomain(['status' => 'active']);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->from(route('admin.domains.show', $domain))
            ->post(route('admin.domains.epp', $domain), ['_token' => 'test-token'])
            ->assertRedirect(route('admin.domains.show', $domain))
            ->assertSessionHas('error', 'Unable to retrieve a registrar-confirmed EPP code. Check registrar credentials and domain status.')
            ->assertSessionMissing('success');
    }

    public function test_admin_epp_request_reports_only_registrar_confirmed_code(): void
    {
        $admin = $this->createAdmin();
        $domain = $this->createDomain(['status' => 'active']);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('getEppCode')
            ->once()
            ->with(Mockery::on(fn (Domain $value): bool => $value->id === $domain->id))
            ->andReturn('AUTH-CODE-123');

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($admin)
            ->from(route('admin.domains.show', $domain))
            ->post(route('admin.domains.epp', $domain))
            ->assertRedirect(route('admin.domains.show', $domain))
            ->assertSessionHas('success', 'The registrar-confirmed EPP Code is: AUTH-CODE-123');
    }

    public function test_admin_premium_dns_failure_does_not_update_local_state(): void
    {
        $admin = $this->createAdmin();
        $domain = $this->createDomain([
            'status' => 'active',
            'premium_dns' => false,
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('setPremiumDns')
            ->once()
            ->with(
                Mockery::on(fn (Domain $value) => $value->id === $domain->id),
                true
            )
            ->andReturnFalse();

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($admin)
            ->from(route('admin.domains.show', $domain))
            ->put(route('admin.domains.premium_dns.toggle', $domain), ['premium_dns' => '1'])
            ->assertRedirect(route('admin.domains.show', $domain))
            ->assertSessionHas('error', 'Premium DNS was not changed because the registrar did not confirm the request.');

        $this->assertFalse($domain->fresh()->premium_dns);
    }

    public function test_admin_premium_dns_updates_only_after_registrar_confirmation(): void
    {
        $admin = $this->createAdmin();
        $domain = $this->createDomain([
            'status' => 'active',
            'premium_dns' => false,
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('setPremiumDns')
            ->once()
            ->with(
                Mockery::on(fn (Domain $value) => $value->id === $domain->id),
                true
            )
            ->andReturnTrue();

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($admin)
            ->from(route('admin.domains.show', $domain))
            ->put(route('admin.domains.premium_dns.toggle', $domain), ['premium_dns' => '1'])
            ->assertRedirect(route('admin.domains.show', $domain))
            ->assertSessionHas('success', 'Premium DNS enabled successfully at the registrar.');

        $this->assertTrue($domain->fresh()->premium_dns);
    }

    public function test_admin_domain_page_does_not_render_premium_dns_toggle_form(): void
    {
        $admin = $this->createAdmin();
        $domain = $this->createDomain([
            'status' => 'active',
            'premium_dns' => false,
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('syncDomainInfo')->once()->andReturnNull();
        $domainService->shouldReceive('getNameservers')->once()->andReturn(['ns1.example.test', 'ns2.example.test']);
        $domainService->shouldReceive('getDnsRecords')->once()->andReturn([]);
        $domainService->shouldReceive('getContacts')->once()->andReturn([]);
        $domainService->shouldReceive('getEmailForwarding')->once()->andReturn([]);

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($admin)
            ->get(route('admin.domains.show', $domain))
            ->assertOk()
            ->assertSee('Requires registrar purchase or activation confirmation')
            ->assertDontSee(route('admin.domains.premium_dns.toggle', $domain), false)
            ->assertDontSee('name="premium_dns"', false);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createDomain(array $overrides = []): Domain
    {
        return Domain::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'example-' . fake()->unique()->numberBetween(1000, 9999) . '.test',
            'status' => 'pending',
            'recurring_amount' => 12.00,
            'auto_renew' => true,
        ], $overrides));
    }

    private function setApplicationEnvironment(string $environment): void
    {
        $this->app->detectEnvironment(fn () => $environment);
        config(['app.env' => $environment]);
    }
}
