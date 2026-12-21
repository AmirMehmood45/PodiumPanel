<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminClientLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_client_with_client_role(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.clients.create'))
            ->assertOk()
            ->assertSee(route('admin.clients.store'), false);

        $response = $this->actingAs($admin)->post(route('admin.clients.store'), [
            'name' => 'Amina Client',
            'email' => 'amina@example.test',
            'phone' => '+15551234567',
            'company' => 'Example Hosting',
            'country' => 'US',
            'address1' => '100 Market Street',
            'address2' => 'Suite 4',
            'city' => 'San Francisco',
            'state' => 'CA',
            'postal_code' => '94105',
            'status' => 'active',
            'password' => 'client-password-123',
            'password_confirmation' => 'client-password-123',
        ]);

        $client = User::where('email', 'amina@example.test')->firstOrFail();

        $response
            ->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('status', 'Client created successfully.');

        $this->assertTrue($client->hasRole('client'));
        $this->assertSame('Amina Client', $client->name);
        $this->assertSame('Example Hosting', $client->company);
        $this->assertSame('US', $client->country);
        $this->assertSame('active', $client->status);
        $this->assertTrue(Hash::check('client-password-123', $client->password));
    }

    public function test_admin_can_update_and_deactivate_client_without_deleting_record(): void
    {
        $admin = $this->adminUser();
        $client = $this->clientUser(['email' => 'old@example.test']);

        $this->actingAs($admin)
            ->get(route('admin.clients.edit', $client))
            ->assertOk()
            ->assertSee(route('admin.clients.update', $client), false);

        $this->actingAs($admin)
            ->put(route('admin.clients.update', $client), [
                'name' => 'Updated Client',
                'email' => 'updated@example.test',
                'phone' => '+15557654321',
                'company' => 'Updated Co',
                'country' => 'GB',
                'address1' => '1 Billing Road',
                'address2' => null,
                'city' => 'London',
                'state' => 'London',
                'postal_code' => 'EC1A1BB',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('status', 'Client updated successfully.');

        $client->refresh();
        $this->assertSame('Updated Client', $client->name);
        $this->assertSame('updated@example.test', $client->email);
        $this->assertSame('GB', $client->country);
        $this->assertTrue($client->hasRole('client'));

        $this->actingAs($admin)
            ->delete(route('admin.clients.destroy', $client))
            ->assertRedirect(route('admin.clients.index'))
            ->assertSessionHas('status', 'Client deactivated successfully.');

        $this->assertSame('inactive', $client->fresh()->status);
        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'email' => 'updated@example.test',
        ]);
    }

    public function test_bulk_action_deactivates_clients_without_deleting_records(): void
    {
        $admin = $this->adminUser();
        $first = $this->clientUser(['status' => 'active']);
        $second = $this->clientUser(['status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.clients.bulk'), [
                'action' => 'deactivate',
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '2 clients processed successfully.');

        $this->assertSame('inactive', $first->fresh()->status);
        $this->assertSame('inactive', $second->fresh()->status);
        $this->assertDatabaseHas('users', ['id' => $first->id]);
        $this->assertDatabaseHas('users', ['id' => $second->id]);
    }

    public function test_admin_client_routes_reject_non_client_users(): void
    {
        $admin = $this->adminUser();
        $staff = $this->adminUser(['email' => 'staff@example.test']);

        $this->actingAs($admin)
            ->get(route('admin.clients.edit', $staff))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.clients.update', $staff), [
                'name' => 'Not A Client',
                'email' => 'staff-updated@example.test',
                'status' => 'inactive',
            ])
            ->assertNotFound();

        $this->assertSame('staff@example.test', $staff->fresh()->email);
    }

    private function adminUser(array $attributes = []): User
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $admin = User::factory()->create($attributes);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function clientUser(array $attributes = []): User
    {
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $client = User::factory()->create(array_merge([
            'status' => 'active',
        ], $attributes));
        $client->assignRole('client');

        return $client;
    }
}
