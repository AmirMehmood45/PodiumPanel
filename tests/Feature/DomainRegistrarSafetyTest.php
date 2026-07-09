<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\TldPricing;
use App\Models\User;
use App\Services\DomainRegistrationService;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_unsupported_registrar_provider_fails_closed_without_namecheap_fallback(): void
    {
        $this->setApplicationEnvironment('production');
        Setting::updateOrCreate(['key' => 'default_registrar'], ['value' => 'unsupported_registrar']);
        Setting::updateOrCreate(['key' => 'registrar_username'], ['value' => 'non-namecheap-user']);
        Setting::updateOrCreate(['key' => 'registrar_api_key'], ['value' => 'non-namecheap-key']);
        Http::fake();

        $domain = $this->createDomain(['status' => 'pending']);

        $result = (new DomainRegistrationService())->registerDomain($domain, 1);

        $this->assertFalse($result);
        $this->assertSame('pending', $domain->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_live_registration_fails_closed_when_registrar_contact_profile_is_incomplete(): void
    {
        $this->setApplicationEnvironment('production');
        $this->configureRegistrarCredentials();
        Http::fake();

        $domain = $this->createDomain(['status' => 'pending']);

        $result = (new DomainRegistrationService())->registerDomain($domain, 1);

        $this->assertFalse($result);
        $this->assertSame('pending', $domain->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_live_registration_uses_valid_user_contact_profile_without_placeholders(): void
    {
        $this->setApplicationEnvironment('production');
        $this->configureRegistrarCredentials();

        Http::fake([
            'api.sandbox.namecheap.com/*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><ApiResponse Status="OK"><Errors/><CommandResponse Type="namecheap.domains.create"><DomainCreateResult Domain="example-live.test" Registered="true"/></CommandResponse></ApiResponse>',
                200
            ),
        ]);

        $user = User::factory()->create([
            'name' => 'Jane Client',
            'email' => 'jane.client@example.test',
            'phone' => '+1.5551234567',
            'company' => 'Client Hosting LLC',
            'country' => 'US',
            'address1' => '742 Evergreen Terrace',
            'address2' => 'Suite 200',
            'city' => 'Springfield',
            'state' => 'IL',
            'postal_code' => '62704',
        ]);
        $domain = $this->createDomain([
            'user_id' => $user->id,
            'domain_name' => 'example-live.test',
            'status' => 'pending',
        ]);

        $result = (new DomainRegistrationService())->registerDomain($domain, 2);

        $this->assertTrue($result);
        $this->assertSame('active', $domain->fresh()->status);

        Http::assertSent(function ($request): bool {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $query['Command'] === 'namecheap.domains.create'
                && $query['DomainName'] === 'example-live.test'
                && $query['Years'] === '2'
                && $query['RegistrantFirstName'] === 'Jane'
                && $query['RegistrantLastName'] === 'Client'
                && $query['RegistrantAddress1'] === '742 Evergreen Terrace'
                && $query['RegistrantAddress2'] === 'Suite 200'
                && $query['RegistrantCity'] === 'Springfield'
                && $query['RegistrantStateProvince'] === 'IL'
                && $query['RegistrantPostalCode'] === '62704'
                && $query['RegistrantCountry'] === 'US'
                && $query['RegistrantPhone'] === '+1.5551234567'
                && $query['RegistrantEmailAddress'] === 'jane.client@example.test'
                && $query['RegistrantOrganizationName'] === 'Client Hosting LLC'
                && $query['TechFirstName'] === 'Jane'
                && $query['AdminFirstName'] === 'Jane'
                && $query['AuxBillingFirstName'] === 'Jane'
                && !in_array('John', $query, true)
                && !in_array('Doe', $query, true)
                && !in_array('123 Fake St', $query, true);
        });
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

    public function test_client_can_request_domain_transfer_invoice_with_visible_lifecycle(): void
    {
        $client = User::factory()->create();
        TldPricing::create([
            'extension' => '.com',
            'register_price' => 12.00,
            'renew_price' => 14.00,
            'transfer_price' => 9.50,
            'is_active' => true,
        ]);

        $this->actingAs($client)
            ->get(route('client.domains.transfer.create'))
            ->assertOk()
            ->assertSee(route('client.domains.transfer.process'), false)
            ->assertSee('Generate Transfer Invoice');

        $this->actingAs($client)
            ->post(route('client.domains.transfer.process'), [
                'domain_name' => 'transfer-client.com',
                'years' => '2',
                'epp_code' => 'CLIENT-EPP-123',
            ])
            ->assertRedirect();

        $domain = Domain::where('domain_name', 'transfer-client.com')->sole();
        $invoice = Invoice::where('user_id', $client->id)->sole();

        $this->assertSame('pending_transfer', $domain->status);
        $this->assertSame('awaiting_payment', $domain->transfer_status);
        $this->assertSame(2, $domain->transfer_years);
        $this->assertSame('CLIENT-EPP-123', $domain->transfer_auth_code);
        $this->assertEquals('14.00', $domain->recurring_amount);
        $this->assertEquals('19.00', $invoice->total);
        $this->assertSame('Domain Transfer - transfer-client.com (2 Year/s)', $invoice->items()->sole()->description);

        $this->actingAs($client)
            ->get(route('client.domains.show', $domain))
            ->assertOk()
            ->assertSee('Transfer Status')
            ->assertSee('Awaiting payment');
    }

    public function test_paid_domain_transfer_invoice_submits_registrar_transfer(): void
    {
        $client = User::factory()->create();
        $domain = $this->createDomain([
            'user_id' => $client->id,
            'domain_name' => 'paid-transfer.test',
            'status' => 'pending_transfer',
            'transfer_status' => 'awaiting_payment',
            'transfer_years' => 1,
            'transfer_auth_code' => 'PAID-EPP-123',
        ]);
        $invoice = $this->createTransferInvoice($domain, 12.00);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('transferDomain')
            ->once()
            ->with(Mockery::on(fn (Domain $value): bool => $value->is($domain)), 'PAID-EPP-123', 1)
            ->andReturnUsing(function (Domain $domain): bool {
                $domain->update([
                    'transfer_status' => 'submitted',
                    'transfer_requested_at' => now(),
                    'registrar' => 'namecheap',
                ]);

                return true;
            });

        $this->app->instance(DomainRegistrationService::class, $domainService);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'pi_transfer_paid');

        $this->assertTrue($completed);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('submitted', $domain->fresh()->transfer_status);
        $this->assertNotNull($domain->fresh()->transfer_requested_at);
    }

    public function test_registrar_transfer_status_sync_marks_completed_transfer_active(): void
    {
        $this->configureRegistrarCredentials();

        Http::fake([
            'api.sandbox.namecheap.com/*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><ApiResponse Status="OK"><Errors/><CommandResponse Type="namecheap.domains.transfer.getStatus"><DomainTransferGetStatusResult Domain="sync-transfer.test" Status="COMPLETED"/></CommandResponse></ApiResponse>',
                200
            ),
        ]);

        $domain = $this->createDomain([
            'domain_name' => 'sync-transfer.test',
            'status' => 'pending_transfer',
            'transfer_status' => 'submitted',
            'transfer_years' => 1,
        ]);

        $synced = (new DomainRegistrationService())->syncTransferStatus($domain);

        $domain->refresh();

        $this->assertTrue($synced);
        $this->assertSame('active', $domain->status);
        $this->assertSame('completed', $domain->transfer_status);
        $this->assertNotNull($domain->transfer_completed_at);
        $this->assertNotNull($domain->registration_date);
        $this->assertNotNull($domain->expiry_date);

        Http::assertSent(function ($request): bool {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $query['Command'] === 'namecheap.domains.transfer.getStatus'
                && $query['DomainName'] === 'sync-transfer.test';
        });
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

    public function test_dummy_registrar_reads_do_not_return_placeholder_data_in_production(): void
    {
        $this->setApplicationEnvironment('production');

        $service = new DomainRegistrationService();
        $domain = $this->createDomain([
            'status' => 'active',
            'expiry_date' => '2026-07-01',
            'registrar_lock' => false,
            'privacy_protection' => false,
        ]);

        $this->assertFalse($service->checkAvailability('available-placeholder.test'));
        $this->assertSame([], $service->getRegistrarPricing());
        $this->assertSame([], $service->getNameservers($domain->domain_name));
        $this->assertSame([], $service->getDnsRecords($domain->domain_name));
        $this->assertSame([], $service->getContacts($domain->domain_name));
        $this->assertSame([], $service->getEmailForwarding($domain->domain_name));

        $service->syncDomainInfo($domain);

        $domain->refresh();
        $this->assertSame('active', $domain->status);
        $this->assertSame('2026-07-01', $domain->expiry_date->toDateString());
        $this->assertFalse($domain->registrar_lock);
        $this->assertFalse($domain->privacy_protection);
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

    private function createTransferInvoice(Domain $domain, float $total): Invoice
    {
        $invoice = Invoice::create([
            'user_id' => $domain->user_id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $invoice->items()->create([
            'description' => "Domain Transfer - {$domain->domain_name} ({$domain->transfer_years} Year/s)",
            'amount' => $total,
            'tax' => 0,
        ]);

        return $invoice;
    }

    private function setApplicationEnvironment(string $environment): void
    {
        $this->app->detectEnvironment(fn () => $environment);
        config(['app.env' => $environment]);
    }

    private function configureRegistrarCredentials(): void
    {
        Setting::updateOrCreate(['key' => 'default_registrar'], ['value' => 'namecheap']);
        Setting::updateOrCreate(['key' => 'registrar_username'], ['value' => 'registrar-user']);
        Setting::updateOrCreate(['key' => 'registrar_api_key'], ['value' => 'registrar-api-key']);
    }
}
