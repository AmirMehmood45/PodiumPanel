<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\TicketReply;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with('user')->orderBy('updated_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($u) use ($search) {
                      $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $tickets = $query->paginate(15)->withQueryString();
        return view('admin.tickets.index', compact('tickets'));
    }

    public function export(\App\Services\ExportService $exporter, Request $request)
    {
        $query = Ticket::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($u) use ($search) {
                      $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $tickets = $query->get();
        
        $columns = [
            'id' => 'Ticket ID',
            'user.name' => 'Client Name',
            'user.email' => 'Client Email',
            'subject' => 'Subject',
            'status' => 'Status',
            'priority' => 'Priority',
            'created_at' => 'Date Created'
        ];

        return $exporter->toCsv($tickets, $columns, 'tickets_export_' . date('Y-m-d'));
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'action' => 'required|in:close,open,delete',
            'ids' => 'required|array',
            'ids.*' => 'exists:tickets,id'
        ]);

        $tickets = Ticket::whereIn('id', $request->ids)->get();

        foreach ($tickets as $ticket) {
            if ($request->action === 'close') {
                $ticket->update(['status' => 'closed']);
            } elseif ($request->action === 'open') {
                $ticket->update(['status' => 'open']);
            } elseif ($request->action === 'delete') {
                $ticket->delete();
            }
        }

        return back()->with('status', count($request->ids) . ' tickets processed successfully.');
    }

    public function show(Ticket $ticket)
    {
        $ticket->load('replies.user', 'user');
        return view('admin.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket, \App\Services\NotificationService $notifications)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'status' => 'required|in:open,answered,closed'
        ]);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        $ticket->update(['status' => $validated['status']]);
        $ticket->refresh();

        // Send Notifications if enabled for client
        $client = $ticket->user;
        $alertMessage = "Your ticket #{$ticket->id} has been updated. Status: {$validated['status']}. Log in to view the reply.";

        $notifications->sendTicketReply($ticket, $reply);

        if ($client->phone) {
            $notifications->sendWhatsApp($client->phone, $alertMessage);
        }

        if ($client->telegram_chat_id) {
            $notifications->sendTelegram($client->telegram_chat_id, $alertMessage);
        }

        return back()->with('status', 'Reply added and ticket status updated.');
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,answered,closed'
        ]);

        $ticket->update(['status' => $validated['status']]);

        return back()->with('status', 'Ticket status updated.');
    }

    public function aiSummarize(Ticket $ticket, \App\Services\AiSupportService $ai)
    {
        $ticket->load('replies.user', 'user');
        $ai->summarizeTicket($ticket);
        return back()->with('status', 'AI Summary generated.');
    }

    public function aiDraft(Ticket $ticket, \App\Services\AiSupportService $ai)
    {
        $ticket->load('replies.user', 'user');
        $draft = $ai->draftReply($ticket);
        
        // We can pass the draft back using session flash
        return back()->with('ai_draft', $draft)->with('status', 'AI Draft generated.');
    }

    public function summarize(Request $request, $id, \App\Services\AiSupportService $ai)
    {
        $ticket = Ticket::with(['replies.user', 'user'])->findOrFail($id);

        $ai->summarizeTicket($ticket);

        return response()->json([
            'message' => 'Ticket summary generated successfully.',
            'ticket' => $ticket->fresh(['replies.user', 'user']),
        ]);
    }

    public function generateAiDraft(Request $request, $id, \App\Services\AiSupportService $ai)
    {
        $ticket = Ticket::with(['replies.user', 'user'])->findOrFail($id);
        $draft = $ai->draftReply($ticket);

        return response()->json([
            'message' => 'Ticket reply draft generated successfully.',
            'draft' => $draft,
        ]);
    }

    public function create()
    {
        abort(501, 'Not implemented');
    }

    public function store(\Illuminate\Http\Request $request)
    {
        return back()->with('error', 'Not implemented');
    }

    public function edit($ticket)
    {
        abort(501, 'Not implemented');
    }

    public function update(\Illuminate\Http\Request $request, $ticket)
    {
        return back()->with('error', 'Not implemented');
    }

    public function destroy($ticket)
    {
        return back()->with('error', 'Not implemented');
    }
}
