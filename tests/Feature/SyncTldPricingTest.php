<?php

namespace Tests\Feature;

use App\Models\TldPricing;
use App\Services\DomainRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SyncTldPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tld_pricing_sync_writes_extension_column_with_normalized_dot_prefix(): void
    {
        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('getRegistrarPricing')
            ->once()
            ->andReturn([
                'COM' => ['register' => 9.58, 'renew' => 10.58, 'transfer' => 8.58],
                '.net' => ['register' => 11.98, 'renew' => 12.98, 'transfer' => 10.98],
            ]);

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->artisan('tld:sync-pricing')
            ->expectsOutput('Updated pricing for .com')
            ->expectsOutput('Updated pricing for .net')
            ->assertExitCode(0);

        $this->assertDatabaseHas('tld_pricings', [
            'extension' => '.com',
            'register_price' => 11.496,
            'renew_price' => 12.696,
            'transfer_price' => 10.296,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('tld_pricings', [
            'extension' => '.net',
            'register_price' => 14.376,
            'renew_price' => 15.576,
            'transfer_price' => 13.176,
            'is_active' => true,
        ]);

        $this->assertSame(['.com', '.net'], TldPricing::query()->orderBy('extension')->pluck('extension')->all());
    }

    public function test_tld_pricing_sync_updates_existing_extension_row(): void
    {
        $existing = TldPricing::create([
            'extension' => '.com',
            'register_price' => 1,
            'renew_price' => 1,
            'transfer_price' => 1,
            'is_active' => false,
        ]);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('getRegistrarPricing')
            ->once()
            ->andReturn([
                '.com' => ['register' => 10, 'renew' => 11, 'transfer' => 12],
            ]);

        $this->app->instance(DomainRegistrationService::class, $domainService);

        $this->artisan('tld:sync-pricing')
            ->expectsOutput('Updated pricing for .com')
            ->assertExitCode(0);

        $this->assertDatabaseCount('tld_pricings', 1);
        $this->assertDatabaseHas('tld_pricings', [
            'id' => $existing->id,
            'extension' => '.com',
            'register_price' => 12,
            'renew_price' => 13.20,
            'transfer_price' => 14.40,
            'is_active' => true,
        ]);
    }
}
