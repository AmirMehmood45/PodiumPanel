<?php

namespace Tests\Feature;

use App\Models\GatewaySettlementRecord;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GatewaySettlementReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_gateway_settlement_rows_and_export_reconciliation(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 100);
        $mismatchInvoice = $this->createInvoice($client, 25);

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '100.00',
                'gateway' => 'manual_stripe',
                'transaction_id' => 'MS-SETTLE-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Manual payment recorded successfully.');

        Transaction::create([
            'user_id' => $client->id,
            'invoice_id' => $mismatchInvoice->id,
            'gateway' => 'manual_stripe',
            'transaction_id' => 'MS-MISMATCH-001',
            'amount' => 25,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $csv = implode("\n", [
            'gateway,provider_event_id,provider_transaction_id,type,amount,currency,settled_at',
            'manual_stripe,settl_001,MS-SETTLE-001,payment,100.00,USD,2026-07-05 10:00:00',
            'manual_stripe,settl_002,MS-MISSING-001,payment,15.00,USD,2026-07-05 10:05:00',
            'manual_stripe,settl_003,MS-MISMATCH-001,payment,30.00,USD,2026-07-05 10:10:00',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.reports.settlements.import'), [
                'settlement_csv' => $csv,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Imported 3 gateway settlement record(s).');

        $this->assertDatabaseHas('gateway_settlement_records', [
            'gateway' => 'manual_stripe',
            'provider_event_id' => 'settl_001',
            'provider_transaction_id' => 'MS-SETTLE-001',
            'reconciliation_status' => 'matched',
            'amount' => '100.00',
            'local_amount' => '100.00',
            'variance' => '0.00',
        ]);

        $this->assertDatabaseHas('gateway_settlement_records', [
            'provider_event_id' => 'settl_002',
            'reconciliation_status' => 'missing_local',
            'amount' => '15.00',
            'local_amount' => null,
            'variance' => '-15.00',
        ]);

        $this->assertDatabaseHas('gateway_settlement_records', [
            'provider_event_id' => 'settl_003',
            'reconciliation_status' => 'amount_mismatch',
            'amount' => '30.00',
            'local_amount' => '25.00',
            'variance' => '-5.00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Provider Settlement Reconciliation')
            ->assertSee(route('admin.reports.export', ['report' => 'provider_settlement']), false);

        $response->assertViewHas('providerSettlementReconciliationSummary', function ($summary): bool {
            return $summary->firstWhere('status', 'matched') !== null
                && $summary->firstWhere('status', 'missing_local') !== null
                && $summary->firstWhere('status', 'amount_mismatch') !== null;
        });

        $csvExport = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'provider_settlement']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Gateway,"Provider Event ID","Provider Transaction ID",Type,Currency,"Provider Amount","Local Amount",Variance,Status,"Settled At"', $csvExport);
        $this->assertStringContainsString('manual_stripe,settl_001,MS-SETTLE-001,payment,USD,100.00,100.00,0.00,matched', $csvExport);
        $this->assertStringContainsString('manual_stripe,settl_002,MS-MISSING-001,payment,USD,15.00,,-15.00,missing_local', $csvExport);
        $this->assertStringContainsString('manual_stripe,settl_003,MS-MISMATCH-001,payment,USD,30.00,25.00,-5.00,amount_mismatch', $csvExport);

        $this->assertSame(3, GatewaySettlementRecord::count());
    }

    public function test_settlement_import_requires_expected_csv_headers(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('admin.reports.index'))
            ->post(route('admin.reports.settlements.import'), [
                'settlement_csv' => "gateway,amount\nstripe,10.00",
            ])
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHasErrors('settlement_csv');

        $this->assertSame(0, GatewaySettlementRecord::count());
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);
    }
}
