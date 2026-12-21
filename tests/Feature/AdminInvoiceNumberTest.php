<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminInvoiceNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_invoices_receive_persisted_invoice_numbers(): void
    {
        $client = User::factory()->create();

        $invoice = $this->createInvoice($client);

        $this->assertSame(Invoice::formatInvoiceNumber($invoice->id), $invoice->invoice_number);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'invoice_number' => Invoice::formatInvoiceNumber($invoice->id),
        ]);
    }

    public function test_admin_invoice_index_searches_by_invoice_number(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create(['name' => 'Searchable Client']);
        $matchingInvoice = $this->createInvoice($client);
        $otherInvoice = $this->createInvoice(User::factory()->create());

        $this->actingAs($admin)
            ->get(route('admin.invoices.index', ['search' => $matchingInvoice->invoice_number]))
            ->assertOk()
            ->assertSee('#' . $matchingInvoice->invoice_number)
            ->assertDontSee('#' . $otherInvoice->invoice_number);
    }

    public function test_admin_invoice_export_includes_invoice_number(): void
    {
        $admin = $this->createAdmin();
        $invoice = $this->createInvoice(User::factory()->create());

        $response = $this->actingAs($admin)
            ->get(route('admin.invoices.export', ['search' => $invoice->invoice_number]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString($invoice->invoice_number, $response->streamedContent());
    }

    public function test_admin_invoice_pdf_download_uses_invoice_number_filename(): void
    {
        $admin = $this->createAdmin();
        $invoice = $this->createInvoice(User::factory()->create());

        $this->actingAs($admin)
            ->get(route('admin.invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader(
                'content-disposition',
                'attachment; filename=invoice_' . $invoice->invoice_number . '.pdf'
            );
    }

    public function test_invoice_number_migration_backfills_existing_rows(): void
    {
        $client = User::factory()->create();

        Schema::table('invoices', function ($table): void {
            $table->dropUnique('invoices_invoice_number_unique');
            $table->dropColumn('invoice_number');
        });

        $id = DB::table('invoices')->insertGetId([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 50,
            'tax' => 0,
            'total' => 50,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = include database_path('migrations/2026_06_28_000001_add_invoice_number_to_invoices_table.php');
        $migration->up();

        $this->assertDatabaseHas('invoices', [
            'id' => $id,
            'invoice_number' => Invoice::formatInvoiceNumber($id),
        ]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createInvoice(User $user, float $total = 100): Invoice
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
}
