<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Setting;
use App\Models\SubAccountPermission;
use App\Models\User;
use App\Services\DomainRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CommercialTenantBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_branded_shell_uses_configured_company_identity_on_guest_and_portal_pages(): void
    {
        Setting::create(['key' => 'company_name', 'value' => 'Acme Cloud Bureau']);
        Setting::create(['key' => 'brand_color', 'value' => '#0f766e']);

        $client = User::factory()->create(['name' => 'Acme Client']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Acme Cloud Bureau</title>', false)
            ->assertSee('data-brand-shell', false)
            ->assertSee('--color-brand-500: #0f766e', false)
            ->assertSee('Acme Cloud Bureau')
            ->assertDontSee('WHMCS Enterprise');

        $this->actingAs($client)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Acme Cloud Bureau</title>', false)
            ->assertSee('data-brand-shell', false)
            ->assertSee('--color-brand-500: #0f766e', false)
            ->assertSee('Acme Cloud Bureau')
            ->assertDontSee('WHMCS Enterprise');
    }

    public function test_sub_account_can_manage_owner_domains_without_cross_client_leakage(): void
    {
        $owner = User::factory()->create(['name' => 'Owner Client']);
        $subAccount = User::factory()->create([
            'name' => 'Domain Operator',
            'parent_id' => $owner->id,
        ]);
        SubAccountPermission::create([
            'user_id' => $subAccount->id,
            'manage_services' => true,
        ]);

        $ownerDomain = Domain::create([
            'user_id' => $owner->id,
            'domain_name' => 'owned-tenant.example',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subYear()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.owner.example', 'ns2.owner.example'],
            'recurring_amount' => 12,
        ]);
        $otherDomain = Domain::create([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'other-tenant.example',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subYear()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.other.example', 'ns2.other.example'],
            'recurring_amount' => 12,
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('syncDomainInfo')
            ->with(Mockery::on(fn (Domain $domain): bool => $domain->is($ownerDomain)))
            ->once();
        $domainService->shouldReceive('getNameservers')
            ->with('owned-tenant.example')
            ->once()
            ->andReturn(['ns1.owner.example', 'ns2.owner.example']);
        $domainService->shouldReceive('setNameservers')
            ->with('owned-tenant.example', ['ns1.updated.example', 'ns2.updated.example'])
            ->once()
            ->andReturnTrue();
        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->actingAs($subAccount)->get(route('client.domains.index'))
            ->assertOk()
            ->assertSee('owned-tenant.example')
            ->assertDontSee('other-tenant.example');

        $this->actingAs($subAccount)->get(route('client.domains.show', $ownerDomain))
            ->assertOk()
            ->assertSee('owned-tenant.example');

        $this->actingAs($subAccount)->get(route('client.domains.dns', $ownerDomain))
            ->assertOk()
            ->assertSee('ns1.owner.example');

        $this->actingAs($subAccount)->put(route('client.domains.dns.update', $ownerDomain), [
            'ns1' => 'ns1.updated.example',
            'ns2' => 'ns2.updated.example',
        ])->assertRedirect();

        $this->actingAs($subAccount)->get(route('client.domains.show', $otherDomain))
            ->assertForbidden();

        $this->actingAs($subAccount)->get(route('client.domains.dns', $otherDomain))
            ->assertForbidden();
    }
}
