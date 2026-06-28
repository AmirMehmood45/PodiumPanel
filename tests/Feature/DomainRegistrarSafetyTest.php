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
