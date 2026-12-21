<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ClientService;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardRevenueGrowthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_revenue_growth_uses_month_over_month_paid_invoice_totals(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-28 12:00:00'));
        Cache::flush();

        $admin = User::factory()->create();
        $client = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $revenuePermission = Permission::firstOrCreate(['name' => 'view revenue', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($revenuePermission);
        $admin->assignRole($adminRole);

        $this->createInvoice($client, 1500, 'paid', Carbon::parse('2026-06-10'));
        $this->createInvoice($client, 1000, 'paid', Carbon::parse('2026-05-10'));
        $this->createInvoice($client, 900, 'paid', Carbon::parse('2025-06-10'));
        $this->createInvoice($client, 400, 'unpaid', Carbon::parse('2026-06-12'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return (float) $stats['monthly_revenue'] === 1500.0
                    && (float) $stats['revenue_growth'] === 50.0;
            });
    }

    public function test_admin_dashboard_labels_pending_service_count_honestly(): void
    {
        Cache::flush();

        $admin = User::factory()->create();
        $client = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $product = Product::create([
            'name' => 'Pending Hosting',
            'type' => 'hosting',
            'description' => 'Pending service fixture',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'pending-service.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => (int) $stats['pending_services'] === 1)
            ->assertSee('Pending Services')
            ->assertDontSee('Pending Orders');
    }

    private function createInvoice(User $user, float $total, string $status, Carbon $createdAt): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => $createdAt->copy()->addDays(7)->toDateString(),
            'paid_at' => $status === 'paid' ? $createdAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
