<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\WebhookEventService;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with(['user', 'assignedStaff'])->orderBy('updated_at', 'desc');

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

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($request->filled('assigned_to')) {
            $request->assigned_to === 'unassigned'
                ? $query->whereNull('assigned_to')
                : $query->where('assigned_to', $request->assigned_to);
        }

        foreach ((clone $query)->get() as $ticket) {
            if ($ticket->refreshSlaStatus()->isDirty('sla_status')) {
                $ticket->save();
            }
        }

        if ($request->filled('sla')) {
            $request->sla === 'breached'
                ? $query->where('sla_status', 'breached')
                : $query->where('sla_status', $request->sla);
        }

        $tickets = $query->paginate(15)->withQueryString();
        $staffUsers = $this->staffUsers();
        $departments = Ticket::departmentOptions();

        return view('admin.tickets.index', compact('tickets', 'staffUsers', 'departments'));
    }

    public function export(\App\Services\ExportService $exporter, Request $request)
    {
        $query = Ticket::with(['user', 'assignedStaff'])->orderBy('created_at', 'desc');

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

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        $tickets = $query->get();
        
        $columns = [
            'id' => 'Ticket ID',
            'user.name' => 'Client Name',
            'user.email' => 'Client Email',
            'subject' => 'Subject',
            'status' => 'Status',
            'priority' => 'Priority',
            'department' => 'Department',
            'assignedStaff.name' => 'Assigned Staff',
            'sla_status' => 'SLA Status',
            'first_response_due_at' => 'First Response Due',
            'resolution_due_at' => 'Resolution Due',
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
        $ticket->load('replies.user', 'user', 'assignedStaff');
        $ticket->refreshSlaStatus();
        if ($ticket->isDirty('sla_status')) {
            $ticket->save();
        }

        $staffUsers = $this->staffUsers();
        $departments = Ticket::departmentOptions();

        return view('admin.tickets.show', compact('ticket', 'staffUsers', 'departments'));
    }

    public function reply(
        Request $request,
        Ticket $ticket,
        \App\Services\NotificationService $notifications,
        WebhookEventService $webhooks,
    )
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

        $ticket->status = $validated['status'];
        $ticket->markStaffResponse();
        if ($validated['status'] === 'closed') {
            $ticket->markResolved();
        }
        $ticket->save();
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

        $webhooks->publishTicketReplied($ticket->fresh(['user']), $reply);

        return back()->with('status', 'Reply added and ticket status updated.');
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,answered,closed'
        ]);

        $ticket->status = $validated['status'];
        if ($validated['status'] === 'closed') {
            $ticket->markResolved();
        } else {
            $ticket->resolved_at = null;
            $ticket->refreshSlaStatus();
        }
        $ticket->save();

        return back()->with('status', 'Ticket status updated.');
    }

    public function updateWorkflow(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'department' => ['required', Rule::in(Ticket::departmentKeys())],
            'priority' => ['required', Rule::in(Ticket::priorityKeys())],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $priorityChanged = $ticket->priority !== $validated['priority'];

        $ticket->department = $validated['department'];
        $ticket->priority = $validated['priority'];
        $ticket->assigned_to = $validated['assigned_to'] ?: null;

        if ($priorityChanged || $ticket->first_response_due_at === null || $ticket->resolution_due_at === null) {
            $ticket->applySlaTargets($ticket->created_at);
        } else {
            $ticket->refreshSlaStatus();
        }

        $ticket->save();

        return back()->with('status', 'Ticket workflow updated.');
    }

    public function escalate(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'escalation_reason' => ['required', 'string', 'max:1000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $ticket->escalated_at = now();
        $ticket->escalation_reason = $validated['escalation_reason'];
        $ticket->assigned_to = $validated['assigned_to'] ?: ($ticket->assigned_to ?: $request->user()->id);

        if ($ticket->status === 'closed') {
            $ticket->status = 'open';
            $ticket->resolved_at = null;
        }

        $ticket->refreshSlaStatus();
        $ticket->save();

        return back()->with('status', 'Ticket escalated for senior support review.');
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

    private function staffUsers()
    {
        return User::whereHas('roles', function ($query): void {
                $query->whereIn('name', ['super-admin', 'admin', 'support-staff']);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

}
