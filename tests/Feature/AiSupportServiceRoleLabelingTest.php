<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\AiSupportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiSupportServiceRoleLabelingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_thread_context_labels_replies_from_spatie_roles(): void
    {
        config(['services.openai.key' => 'test-openai-key']);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Draft response']],
                ],
            ]),
        ]);

        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'support-staff', 'guard_name' => 'web']);

        $client = User::factory()->create(['name' => 'Taylor Client']);
        $admin = User::factory()->create(['name' => 'Morgan Admin']);
        $supportStaff = User::factory()->create(['name' => 'Riley Support']);

        $client->assignRole('client');
        $admin->assignRole('admin');
        $supportStaff->assignRole('support-staff');

        $ticket = Ticket::create([
            'user_id' => $client->id,
            'subject' => 'Cannot access cPanel',
            'status' => 'open',
            'priority' => 'high',
            'department' => 'technical',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'message' => 'Client reply.',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'message' => 'Admin reply.',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $supportStaff->id,
            'message' => 'Support staff reply.',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'message' => 'AI generated context.',
            'is_ai_generated' => true,
        ]);

        app(AiSupportService::class)->draftReply($ticket);

        Http::assertSent(function (Request $request) {
            $prompt = $request->data()['messages'][1]['content'];

            return str_contains($prompt, 'Client (Taylor Client): Client reply.')
                && str_contains($prompt, 'Support Agent (Morgan Admin): Admin reply.')
                && str_contains($prompt, 'Support Agent (Riley Support): Support staff reply.')
                && str_contains($prompt, 'AI Assistant (AI Assistant): AI generated context.');
        });
    }
}
