<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientTicketCloseTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_close_their_own_ticket(): void
    {
        $user = User::factory()->create();

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'department' => 'support',
            'subject' => 'Need help',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('client.tickets.show', $ticket))
            ->post(route('client.tickets.close', $ticket));

        $response
            ->assertRedirect(route('client.tickets.show', $ticket))
            ->assertSessionHas('status', 'Ticket closed.');

        $this->assertDatabaseHas(Ticket::class, [
            'id' => $ticket->id,
            'user_id' => $user->id,
            'status' => 'closed',
        ]);
    }

    public function test_client_cannot_close_another_clients_ticket(): void
    {
        $owner = User::factory()->create();
        $otherClient = User::factory()->create();

        $ticket = Ticket::create([
            'user_id' => $owner->id,
            'department' => 'support',
            'subject' => 'Private issue',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $response = $this
            ->actingAs($otherClient)
            ->post(route('client.tickets.close', $ticket));

        $response->assertForbidden();

        $this->assertDatabaseHas(Ticket::class, [
            'id' => $ticket->id,
            'user_id' => $owner->id,
            'status' => 'open',
        ]);
    }
}
