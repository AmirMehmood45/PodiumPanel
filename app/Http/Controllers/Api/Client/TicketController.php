<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Api\ApiController;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Services\WebhookEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Ticket::where('user_id', $request->user()->getOwnerId())
            ->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('subject', 'like', "%{$search}%")
                    ->orWhere('id', $search);
            });
        }

        return $this->paginated($query->paginate(15));
    }

    public function store(Request $request, WebhookEventService $webhooks): JsonResponse
    {
        $validated = $request->validate([
            'department' => ['required', Rule::in(Ticket::departmentKeys())],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'priority' => ['required', Rule::in(Ticket::priorityKeys())],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $ticket = new Ticket([
            'user_id' => $request->user()->getOwnerId(),
            'department' => $validated['department'],
            'subject' => $validated['subject'],
            'status' => 'open',
            'priority' => $validated['priority'],
        ]);
        $ticket->applySlaTargets(now());
        $ticket->save();

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->getOwnerId(),
            'message' => $validated['message'],
        ]);

        $this->storeAttachments($request, $reply);
        $webhooks->publishTicketCreated($ticket->fresh(['user']), $reply);

        return response()->json([
            'message' => 'Ticket created successfully.',
            'ticket' => $ticket->fresh(['replies']),
        ], 201);
    }

    public function reply(Request $request, int $ticket, WebhookEventService $webhooks): JsonResponse
    {
        $ticket = Ticket::where('user_id', $request->user()->getOwnerId())->findOrFail($ticket);

        $validated = $request->validate([
            'message' => ['required', 'string'],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->getOwnerId(),
            'message' => $validated['message'],
        ]);

        $this->storeAttachments($request, $reply);
        $ticket->status = 'open';
        $ticket->refreshSlaStatus();
        $ticket->save();
        $webhooks->publishTicketReplied($ticket->fresh(['user']), $reply);

        return response()->json([
            'message' => 'Reply added successfully.',
            'ticket' => $ticket->fresh(['replies']),
        ]);
    }

    private function storeAttachments(Request $request, TicketReply $reply): void
    {
        if (!$request->hasFile('attachments')) {
            return;
        }

        foreach ($request->file('attachments') as $file) {
            $path = $file->store('ticket_attachments');
            TicketAttachment::create([
                'ticket_reply_id' => $reply->id,
                'filename' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
            ]);
        }
    }
}
