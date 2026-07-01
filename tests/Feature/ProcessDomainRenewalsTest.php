<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Services\DomainRegistrationService;
use App\Services\InvoicePaymentCompletionService;
use App\Services\NotificationService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class ProcessDomainRenewalsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_expiration_alert_does_not_renew_domain_or_create_invoice(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-01 09:00:00'));

        $domain = $this->createDomain([
            'auto_renew' => false,
            'expiry_date' => '2026-07-08',
        ]);

        $notifications = Mockery::mock(NotificationService::class);
        $notifications->shouldReceive('sendDomainExpiryAlert')
            ->once()
            ->with(Mockery::on(fn (Domain $value): bool => $value->is($domain)), 7)
            ->andReturnTrue();
        $notifications->shouldNotReceive('sendInvoiceGenerated');
        $this->app->instance(NotificationService::class, $notifications);

        $this->artisan('domains:process-renewals')
            ->expectsOutputToContain("Sending 7-day expiration alert for {$domain->domain_name}")
            ->assertExitCode(0);

        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame('2026-07-08', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_auto_renewal_generates_unpaid_invoice_without_registrar_renewal(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-01 09:00:00'));

        $domain = $this->createDomain([
            'auto_renew' => true,
            'expiry_date' => '2026-07-08',
            'recurring_amount' => 19.50,
        ]);

        $notifications = Mockery::mock(NotificationService::class);
        $notifications->shouldReceive('sendDomainExpiryAlert')->once()->andReturnTrue();
        $notifications->shouldReceive('sendInvoiceGenerated')
            ->once()
            ->with(Mockery::on(fn (Invoice $invoice): bool => $invoice->user_id === $domain->user_id))
            ->andReturnTrue();
        $this->app->instance(NotificationService::class, $notifications);

        $this->artisan('domains:process-renewals')
            ->expectsOutputToContain("Generated renewal invoice #")
            ->assertExitCode(0);

        $invoice = Invoice::with('items')->sole();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertEquals(19.50, $invoice->total);
        $this->assertSame(now()->toDateString(), Carbon::parse($invoice->due_date)->toDateString());
        $this->assertSame("Domain Renewal - {$domain->domain_name} (1 Year/s)", $invoice->items->sole()->description);
        $this->assertSame('2026-07-08', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_auto_renewal_does_not_create_duplicate_unpaid_invoice(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-01 09:00:00'));

        $domain = $this->createDomain([
            'auto_renew' => true,
            'expiry_date' => '2026-07-08',
        ]);
        $this->createRenewalInvoice($domain);

        $notifications = Mockery::mock(NotificationService::class);
        $notifications->shouldReceive('sendDomainExpiryAlert')->once()->andReturnTrue();
        $notifications->shouldNotReceive('sendInvoiceGenerated');
        $this->app->instance(NotificationService::class, $notifications);

        $this->artisan('domains:process-renewals')
            ->expectsOutputToContain("Renewal invoice already exists for {$domain->domain_name}")
            ->assertExitCode(0);

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 1);
        $this->assertSame('2026-07-08', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_paid_domain_renewal_invoice_triggers_registrar_renewal(): void
    {
        $domain = $this->createDomain([
            'expiry_date' => '2026-07-08',
        ]);
        $invoice = $this->createRenewalInvoice($domain);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('renewDomain')
            ->once()
            ->with(Mockery::on(fn (Domain $value): bool => $value->is($domain)), 1)
            ->andReturnUsing(function (Domain $domain): bool {
                $domain->update(['expiry_date' => Carbon::parse($domain->expiry_date)->addYear()]);

                return true;
            });
        $this->app->instance(DomainRegistrationService::class, $domainService);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'pi_domain_renewal_paid');

        $this->assertTrue($completed);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('2027-07-08', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_paid_domain_renewal_invoice_failure_leaves_expiry_unchanged(): void
    {
        $domain = $this->createDomain([
            'expiry_date' => '2026-07-08',
        ]);
        $invoice = $this->createRenewalInvoice($domain);

        $domainService = Mockery::mock(DomainRegistrationService::class);
        $domainService->shouldReceive('renewDomain')->once()->andReturnFalse();
        $this->app->instance(DomainRegistrationService::class, $domainService);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'pi_domain_renewal_failed');

        $this->assertTrue($completed);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('2026-07-08', $domain->fresh()->expiry_date->toDateString());
    }

    private function createDomain(array $overrides = []): Domain
    {
        return Domain::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'renewal-' . fake()->unique()->numberBetween(1000, 9999) . '.test',
            'status' => 'active',
            'expiry_date' => '2026-07-08',
            'auto_renew' => true,
            'recurring_amount' => 12.00,
        ], $overrides));
    }

    private function createRenewalInvoice(Domain $domain): Invoice
    {
        $invoice = Invoice::create([
            'user_id' => $domain->user_id,
            'status' => 'unpaid',
            'subtotal' => $domain->recurring_amount,
            'tax' => 0,
            'total' => $domain->recurring_amount,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => "Domain Renewal - {$domain->domain_name} (1 Year/s)",
            'amount' => $domain->recurring_amount,
            'tax' => 0,
        ]);

        return $invoice;
    }
}
