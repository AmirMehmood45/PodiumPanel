<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\WebhookEventService;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::where('user_id', $request->user()->getOwnerId());

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($query) use ($search): void {
                $query->where('subject', 'LIKE', '%' . $search . '%')
                    ->orWhere('id', $search);
            });
        }

        $tickets = $query->orderBy('updated_at', 'desc')->paginate(15)->withQueryString();

        return view('client.tickets.index', compact('tickets'));
    }

    public function create()
    {
        return view('client.tickets.create', [
            'departments' => Ticket::departmentOptions(),
            'priorities' => Ticket::priorityOptions(),
        ]);
    }

    public function store(Request $request, WebhookEventService $webhooks)
    {
        $validated = $request->validate([
            'department' => ['required', Rule::in(Ticket::departmentKeys())],
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'priority' => ['required', Rule::in(Ticket::priorityKeys())],
            'attachments.*' => 'nullable|file|max:10240' // 10MB max per file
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

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('ticket_attachments');
                \App\Models\TicketAttachment::create([
                    'ticket_reply_id' => $reply->id,
                    'filename' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        $webhooks->publishTicketCreated($ticket->fresh(['user']), $reply);

        return redirect()->route('client.tickets.show', $ticket)->with('status', 'Ticket created successfully.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $ticket->load('replies.user');
        return view('client.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket, WebhookEventService $webhooks)
    {
        if ($ticket->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $validated = $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240'
        ]);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->getOwnerId(),
            'message' => $validated['message'],
        ]);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('ticket_attachments');
                \App\Models\TicketAttachment::create([
                    'ticket_reply_id' => $reply->id,
                    'filename' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        $ticket->status = 'open';
        $ticket->refreshSlaStatus();
        $ticket->save();
        $webhooks->publishTicketReplied($ticket->fresh(['user']), $reply);

        return back()->with('status', 'Reply added successfully.');
    }

    public function downloadAttachment(Request $request, \App\Models\TicketAttachment $attachment)
    {
        // Must own the ticket
        if ($attachment->reply->ticket->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        return response()->download(storage_path('app/' . $attachment->file_path), $attachment->filename);
    }

    public function close(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $ticket->update(['status' => 'closed']);

        return back()->with('status', 'Ticket closed.');
    }
}
