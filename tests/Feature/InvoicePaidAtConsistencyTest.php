<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoicePaidAtConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_verified_invoice_payment_sets_paid_at_and_reports_count_the_payment_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-28 12:00:00'));

        $client = User::factory()->create();
        $admin = $this->createAdmin();
        $invoice = $this->createUnpaidInvoice($client, 125);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('provisionAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->assertTrue(
            app(InvoicePaymentCompletionService::class)
                ->recordVerifiedPayment($invoice, 'stripe', 'txn_paid_at_report')
        );

        $invoice = $invoice->fresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);

        $this->assertReportIncomeThisMonth($admin, 125);
    }

    public function test_admin_single_mark_paid_sets_paid_at_and_reports_count_the_payment_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-28 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client, 210);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->put(route('admin.invoices.update', $invoice), ['status' => 'paid'])
            ->assertRedirect(route('admin.invoices.show', $invoice));

        $invoice = $invoice->fresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);

        $this->assertReportIncomeThisMonth($admin, 210);
    }

    public function test_admin_bulk_mark_paid_sets_paid_at_and_reports_count_the_payment_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-28 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client, 340);

        $this->actingAs($admin)
            ->from(route('admin.invoices.index'))
            ->post(route('admin.invoices.bulk'), [
                'action' => 'mark_paid',
                'ids' => [$invoice->id],
            ])
            ->assertRedirect(route('admin.invoices.index'));

        $invoice = $invoice->fresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);

        $this->assertReportIncomeThisMonth($admin, 340);
    }

    public function test_admin_bulk_mark_unpaid_clears_paid_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-28 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createPaidInvoice($client, 55);

        $this->actingAs($admin)
            ->from(route('admin.invoices.index'))
            ->post(route('admin.invoices.bulk'), [
                'action' => 'mark_unpaid',
                'ids' => [$invoice->id],
            ])
            ->assertRedirect(route('admin.invoices.index'));

        $invoice = $invoice->fresh();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->paid_at);

        $this->assertReportIncomeThisMonth($admin, 0);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createUnpaidInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);
    }

    private function createPaidInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'paid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
            'paid_at' => now(),
        ]);
    }

    private function assertReportIncomeThisMonth(User $admin, float $expected): void
    {
        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('incomeThisMonth', function ($incomeThisMonth) use ($expected): bool {
                return (float) $incomeThisMonth === $expected;
            });
    }
}
