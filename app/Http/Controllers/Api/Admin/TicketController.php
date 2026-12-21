<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\AiSupportService;
use App\Services\NotificationService;
use App\Services\WebhookEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Ticket::with(['user', 'assignedStaff'])->orderByDesc('updated_at');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('subject', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', (string) $request->string('priority'));
        }

        if ($request->filled('department')) {
            $query->where('department', (string) $request->string('department'));
        }

        if ($request->filled('sla')) {
            $query->where('sla_status', (string) $request->string('sla'));
        }

        return $this->paginated($query->paginate(15));
    }

    public function summarize(int $ticket, AiSupportService $ai): JsonResponse
    {
        $ticket = Ticket::with(['replies.user', 'user'])->findOrFail($ticket);
        $ai->summarizeTicket($ticket);

        return response()->json([
            'message' => 'Ticket summary generated successfully.',
            'ticket' => $ticket->fresh(['replies.user', 'user']),
        ]);
    }

    public function reply(
        Request $request,
        int $ticket,
        NotificationService $notifications,
        WebhookEventService $webhooks,
    ): JsonResponse
    {
        $ticket = Ticket::with('user')->findOrFail($ticket);

        $validated = $request->validate([
            'message' => ['required', 'string'],
            'status' => ['required', 'in:open,answered,closed'],
        ]);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        $ticket->status = $validated['status'];
        $ticket->markStaffResponse();
        if ($validated['status'] === 'closed') {
            $ticket->markResolved();
        }
        $ticket->save();
        $ticket->refresh();

        $client = $ticket->user;
        $alertMessage = "Your ticket #{$ticket->id} has been updated. Status: {$validated['status']}. Log in to view the reply.";

        $notifications->sendTicketReply($ticket, $reply);

        if ($client->phone) {
            $notifications->sendWhatsApp($client->phone, $alertMessage);
        }

        if ($client->telegram_chat_id) {
            $notifications->sendTelegram($client->telegram_chat_id, $alertMessage);
        }

        $webhooks->publishTicketReplied($ticket->fresh(['user']), $reply);

        return response()->json([
            'message' => 'Reply added and ticket status updated.',
            'ticket' => $ticket->fresh(['replies.user', 'user']),
        ]);
    }

    public function generateAiDraft(int $ticket, AiSupportService $ai): JsonResponse
    {
        $ticket = Ticket::with(['replies.user', 'user'])->findOrFail($ticket);
        $draft = $ai->draftReply($ticket);

        return response()->json([
            'message' => 'Ticket reply draft generated successfully.',
            'draft' => $draft,
        ]);
    }
}
