<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminReportMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reports_include_mrr_churn_tax_aging_and_settlement_metrics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create([
            'country' => 'US',
            'state' => 'CA',
            'created_at' => Carbon::parse('2026-05-10 09:00:00'),
            'updated_at' => Carbon::parse('2026-05-10 09:00:00'),
        ]);
        $product = $this->createProduct();

        $activeMonthlyService = $this->createService($client, $product, 'active', 'monthly', 100);
        $this->createService($client, $product, 'active', 'annually', 1200);
        $this->createService($client, $product, 'suspended', 'quarterly', 300);
        $this->createService($client, $product, 'terminated', 'monthly', 50, Carbon::parse('2026-07-03 10:00:00'));
        $this->createService($client, $product, 'cancelled', 'monthly', 40, Carbon::parse('2026-06-25 10:00:00'));

        $paidInvoice = $this->createInvoice($client, 'paid', 100, 15, '2026-07-02', '2026-07-02');
        InvoiceItem::create([
            'invoice_id' => $paidInvoice->id,
            'description' => 'Report Hosting monthly service',
            'amount' => 100,
            'tax' => 15,
            'related_service_id' => $activeMonthlyService->id,
        ]);
        $this->createInvoice($client, 'paid', 200, 20, '2026-06-15', '2026-06-15');

        $currentInvoice = $this->createInvoice($client, 'unpaid', 90, 0, '2026-07-20');
        $oneToThirtyInvoice = $this->createInvoice($client, 'unpaid', 120, 0, '2026-06-20');
        $this->createInvoice($client, 'unpaid', 200, 0, '2026-05-20');
        $this->createOrder($client, $product, $activeMonthlyService, $paidInvoice, Order::STATUS_PENDING_PAYMENT, 115);
        $this->createOrder($client, $product, null, null, Order::STATUS_PENDING_REVIEW, 75);
        $this->createOrder($client, $product, $activeMonthlyService, null, Order::STATUS_ACTIVE, 0);

        Transaction::create([
            'invoice_id' => $oneToThirtyInvoice->id,
            'gateway' => 'bank_transfer',
            'transaction_id' => 'partial-aging-001',
            'amount' => 20,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $payment = Transaction::create([
            'invoice_id' => $paidInvoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 'stripe-payment-001',
            'amount' => 115,
            'currency' => 'USD',
            'status' => 'completed',
            'provider_status' => 'succeeded',
        ]);

        Transaction::create([
            'invoice_id' => $paidInvoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 'stripe-refund-001',
            'refunded_transaction_id' => $payment->id,
            'amount' => -15,
            'currency' => 'USD',
            'status' => 'completed',
            'provider_status' => 'succeeded',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Current MRR')
            ->assertSee('A/R Aging')
            ->assertSee('Tax Summary')
            ->assertSee('Product Revenue')
            ->assertSee('Client Cohorts')
            ->assertSee('Tax Jurisdictions')
            ->assertSee('Order Operations')
            ->assertSee(route('admin.reports.export', ['report' => 'mrr']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'aging']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'tax']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'product_revenue']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'client_cohorts']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'tax_jurisdictions']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'orders']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'settlement']), false);

        $response->assertViewHas('mrrSummary', function (array $summary): bool {
            return (float) $summary['current_mrr'] === 300.0
                && (int) $summary['billable_services'] === 3
                && (int) $summary['churned_services_this_month'] === 1
                && (float) $summary['lost_mrr_this_month'] === 50.0;
        });

        $response->assertViewHas('agingBuckets', function (array $buckets): bool {
            return (float) $buckets['current']['balance'] === 90.0
                && (float) $buckets['1_30']['balance'] === 100.0
                && (float) $buckets['31_60']['balance'] === 200.0
                && (int) $buckets['1_30']['count'] === 1;
        });

        $response->assertViewHas('taxSummary', function ($summary): bool {
            $row = $summary->firstWhere('currency', 'USD');

            return $row !== null
                && (int) $row->invoice_count === 1
                && (float) $row->subtotal === 100.0
                && (float) $row->tax === 15.0
                && (float) $row->total === 115.0;
        });

        $response->assertViewHas('gatewaySettlementSummary', function ($summary): bool {
            $row = $summary->firstWhere('gateway', 'stripe');

            return $row !== null
                && (float) $row->gross_payments === 115.0
                && (float) $row->refunds === 15.0
                && (float) $row->net_settled === 100.0;
        });

        $response->assertViewHas('productRevenueSummary', function ($summary): bool {
            $row = $summary->firstWhere('product', 'Report Hosting');

            return $row !== null
                && (int) $row['invoice_count'] === 1
                && (int) $row['line_items'] === 1
                && (float) $row['subtotal'] === 100.0
                && (float) $row['tax'] === 15.0
                && (float) $row['total'] === 115.0;
        });

        $response->assertViewHas('clientCohortSummary', function ($summary): bool {
            $row = $summary->firstWhere('cohort', 'May 2026');

            return $row !== null
                && (int) $row['new_clients'] === 1
                && (int) $row['paying_clients'] === 1
                && (int) $row['active_services'] === 2
                && (float) $row['mrr'] === 200.0
                && (float) $row['paid_revenue'] === 335.0;
        });

        $response->assertViewHas('taxJurisdictionSummary', function ($summary): bool {
            $row = $summary->firstWhere('country', 'US');

            return $row !== null
                && $row['state'] === 'CA'
                && (int) $row['invoice_count'] === 1
                && (float) $row['subtotal'] === 100.0
                && (float) $row['tax'] === 15.0
                && (float) $row['effective_tax_rate'] === 15.0;
        });

        $response->assertViewHas('orderOperationsSummary', function ($summary): bool {
            $pendingPayment = $summary->firstWhere('status', Order::STATUS_PENDING_PAYMENT);
            $pendingReview = $summary->firstWhere('status', Order::STATUS_PENDING_REVIEW);
            $active = $summary->firstWhere('status', Order::STATUS_ACTIVE);

            return $pendingPayment !== null
                && (int) $pendingPayment['orders'] === 1
                && (int) $pendingPayment['invoice_linked_orders'] === 1
                && (int) $pendingPayment['service_linked_orders'] === 1
                && (float) $pendingPayment['total_amount'] === 115.0
                && $pendingReview !== null
                && (int) $pendingReview['orders'] === 1
                && (int) $pendingReview['invoice_linked_orders'] === 0
                && $active !== null
                && (int) $active['orders'] === 1;
        });

        $this->assertTrue($currentInvoice->fresh()->balanceDue() > 0);
    }

    public function test_admin_report_export_returns_csv_for_selected_report(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create();

        $this->createInvoice($client, 'unpaid', 120, 0, '2026-06-20');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'aging']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Bucket,Currency,"Invoice Count",Balance', $csv);
        $this->assertStringContainsString('"1-30 days",USD,1,120.00', $csv);
    }

    public function test_admin_report_export_returns_csv_for_commercial_report_pack(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 12:00:00'));

        $admin = $this->createAdmin();
        $client = User::factory()->create([
            'country' => 'GB',
            'state' => 'London',
            'created_at' => Carbon::parse('2026-07-01 09:00:00'),
            'updated_at' => Carbon::parse('2026-07-01 09:00:00'),
        ]);
        $product = $this->createProduct();
        $service = $this->createService($client, $product, 'active', 'monthly', 75);
        $invoice = $this->createInvoice($client, 'paid', 75, 15, '2026-07-03', '2026-07-03');

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Report Hosting monthly service',
            'amount' => 75,
            'tax' => 15,
            'related_service_id' => $service->id,
        ]);
        $this->createOrder($client, $product, $service, $invoice, Order::STATUS_PENDING_PAYMENT, 90);

        $productRevenue = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'product_revenue']))
            ->assertOk()
            ->streamedContent();

        $clientCohorts = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'client_cohorts']))
            ->assertOk()
            ->streamedContent();

        $taxJurisdictions = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'tax_jurisdictions']))
            ->assertOk()
            ->streamedContent();

        $orders = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'orders']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Product,Type,Currency,"Invoice Count","Line Items",Subtotal,Tax,Total', $productRevenue);
        $this->assertStringContainsString('"Report Hosting",hosting,USD,1,1,75.00,15.00,90.00', $productRevenue);
        $this->assertStringContainsString('Cohort,"New Clients","Paying Clients","Active Services",MRR,"Paid Revenue"', $clientCohorts);
        $this->assertStringContainsString('"Jul 2026",1,1,1,75.00,90.00', $clientCohorts);
        $this->assertStringContainsString('Country,State,Currency,"Invoice Count",Subtotal,Tax,Total,"Effective Tax Rate"', $taxJurisdictions);
        $this->assertStringContainsString('GB,London,USD,1,75.00,15.00,90.00,20.00', $taxJurisdictions);
        $this->assertStringContainsString('Status,Orders,"Invoice Linked Orders","Service Linked Orders","Total Amount"', $orders);
        $this->assertStringContainsString('pending_payment,1,1,1,90.00', $orders);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createProduct(): Product
    {
        return Product::create([
            'name' => 'Report Hosting',
            'type' => 'hosting',
            'description' => 'Report fixture product',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
    }

    private function createService(
        User $client,
        Product $product,
        string $status,
        string $billingCycle,
        float $amount,
        ?Carbon $updatedAt = null
    ): ClientService {
        $timestamp = $updatedAt ?? now();

        return ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => strtolower($status) . '-' . uniqid() . '.test',
            'status' => $status,
            'billing_cycle' => $billingCycle,
            'recurring_amount' => $amount,
            'next_due_date' => now()->addMonth()->toDateString(),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }

    private function createInvoice(
        User $client,
        string $status,
        float $subtotal,
        float $tax,
        string $dueDate,
        ?string $paidAt = null
    ): Invoice {
        return Invoice::create([
            'user_id' => $client->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
            'currency' => 'USD',
            'due_date' => Carbon::parse($dueDate)->toDateString(),
            'paid_at' => $paidAt ? Carbon::parse($paidAt) : null,
            'created_at' => Carbon::parse($dueDate),
            'updated_at' => Carbon::parse($dueDate),
        ]);
    }

    private function createOrder(
        User $client,
        Product $product,
        ?ClientService $service,
        ?Invoice $invoice,
        string $status,
        float $total
    ): Order {
        return Order::create([
            'order_number' => Order::nextOrderNumber(),
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service?->id,
            'invoice_id' => $invoice?->id,
            'status' => $status,
            'total_amount' => $total,
            'billing_cycle' => 'monthly',
            'domain' => strtolower(str_replace('_', '-', $status)) . '.report.test',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
