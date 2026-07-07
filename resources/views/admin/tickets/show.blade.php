<x-app-layout>
    <x-slot name="header">
        Ticket #{{ $ticket->id }}: {{ $ticket->subject }}
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Sidebar: Ticket Info & Actions -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Ticket Info</h3>
                    
                    <ul class="space-y-4">
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Client</span>
                            <span class="font-bold text-indigo-600">{{ $ticket->user->name }}</span>
                            <span class="block text-sm text-slate-500">{{ $ticket->user->email }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Department</span>
                            <span class="font-bold text-slate-900">{{ $departments[$ticket->department] ?? ucfirst($ticket->department) }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Priority</span>
                            <span class="font-bold text-slate-900">{{ ucfirst($ticket->priority) }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Assigned To</span>
                            <span class="font-bold text-slate-900">{{ optional($ticket->assignedStaff)->name ?? 'Unassigned' }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">SLA Status</span>
                            @if($ticket->sla_status === 'breached')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200 uppercase tracking-wide">Breached</span>
                            @elseif($ticket->sla_status === 'met')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 uppercase tracking-wide">Met</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-700 border border-sky-200 uppercase tracking-wide">Pending</span>
                            @endif
                        </li>
                        @if($ticket->first_response_due_at)
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">First Response Due</span>
                            <span class="font-bold text-slate-900">{{ $ticket->first_response_due_at->format('M j, Y H:i') }}</span>
                            @if($ticket->first_responded_at)
                            <span class="block text-sm text-slate-500">Responded {{ $ticket->first_responded_at->format('M j, Y H:i') }}</span>
                            @endif
                        </li>
                        @endif
                        @if($ticket->resolution_due_at)
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Resolution Due</span>
                            <span class="font-bold text-slate-900">{{ $ticket->resolution_due_at->format('M j, Y H:i') }}</span>
                            @if($ticket->resolved_at)
                            <span class="block text-sm text-slate-500">Resolved {{ $ticket->resolved_at->format('M j, Y H:i') }}</span>
                            @endif
                        </li>
                        @endif
                        @if($ticket->escalated_at)
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Escalated</span>
                            <span class="font-bold text-slate-900">{{ $ticket->escalated_at->format('M j, Y H:i') }}</span>
                            <span class="block text-sm text-slate-500">{{ $ticket->escalation_reason }}</span>
                        </li>
                        @endif
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Created</span>
                            <span class="font-bold text-slate-900">{{ $ticket->created_at->format('M j, Y H:i') }}</span>
                        </li>
                    </ul>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Actions</h3>
                    
                    <form action="{{ route('admin.tickets.updateStatus', $ticket) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center space-x-2">
                            <label for="ticket-status-update" class="sr-only">Ticket status</label>
                            <select id="ticket-status-update" name="status" class="flex-1 bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Open</option>
                                <option value="answered" {{ $ticket->status === 'answered' ? 'selected' : '' }}>Answered</option>
                                <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Closed</option>
                            </select>
                            <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white px-3 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">Update</button>
                        </div>
                    </form>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Workflow</h3>

                    <form action="{{ route('admin.tickets.workflow.update', $ticket) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="ticket-workflow-department" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Department</label>
                            <select id="ticket-workflow-department" name="department" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                @foreach($departments as $key => $label)
                                    <option value="{{ $key }}" {{ $ticket->department === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ticket-workflow-priority" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Priority</label>
                            <select id="ticket-workflow-priority" name="priority" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                @foreach(\App\Models\Ticket::priorityOptions() as $key => $priority)
                                    <option value="{{ $key }}" {{ $ticket->priority === $key ? 'selected' : '' }}>{{ $priority['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ticket-workflow-assigned-to" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Assign Staff</label>
                            <select id="ticket-workflow-assigned-to" name="assigned_to" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                <option value="">Unassigned</option>
                                @foreach($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" {{ (int) $ticket->assigned_to === (int) $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-700 text-white px-3 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">Update Workflow</button>
                    </form>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Escalation</h3>

                    <form action="{{ route('admin.tickets.escalate', $ticket) }}" method="POST" class="space-y-4" data-confirm="Escalate this ticket and notify staff ownership?">
                        @csrf
                        <div>
                            <label for="ticket-escalation-assigned-to" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Assign Escalation To</label>
                            <select id="ticket-escalation-assigned-to" name="assigned_to" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                <option value="">Current staff user</option>
                                @foreach($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" {{ (int) $ticket->assigned_to === (int) $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ticket-escalation-reason" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Reason</label>
                            <textarea id="ticket-escalation-reason" name="escalation_reason" rows="3" required class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium" placeholder="Summarize why this needs escalation.">{{ old('escalation_reason') }}</textarea>
                        </div>
                        <button type="submit" class="w-full bg-rose-600 hover:bg-rose-500 text-white px-3 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">Escalate Ticket</button>
                    </form>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">AI Support Assistant</h3>
                    
                    @if($ticket->ai_summary)
                    <div class="mb-4 bg-indigo-50 border border-indigo-100 rounded-lg p-3">
                        <span class="block text-xs font-bold text-indigo-700 uppercase tracking-wider mb-1">Thread Summary</span>
                        <p class="text-sm text-indigo-900 font-medium leading-relaxed">{{ $ticket->ai_summary }}</p>
                    </div>
                    @endif

                    <div class="flex flex-col space-y-2">
                        <form action="{{ route('admin.tickets.ai.summarize', $ticket) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-800 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center justify-center">
                                <svg class="w-4 h-4 mr-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                Generate AI Summary
                            </button>
                        </form>
                        
                        <form action="{{ route('admin.tickets.ai.draft', $ticket) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-800 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center justify-center">
                                <svg class="w-4 h-4 mr-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Auto-Draft Reply
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Replies & Form -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Reply Form -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden mb-8 border-t-4 border-t-indigo-500">
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="font-bold text-slate-900">Post Reply</h3>
                    </div>
                    <form action="{{ route('admin.tickets.reply', $ticket) }}" method="POST" class="p-6">
                        @csrf
                        <label for="ticket-reply-message" class="sr-only">Ticket reply message</label>
                        <textarea id="ticket-reply-message" name="message" rows="5" required placeholder="Type your response here..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 placeholder-slate-400 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium mb-4">{{ session('ai_draft') }}</textarea>
                        
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <label for="ticket-reply-status" class="text-sm font-bold text-slate-700">Set Status:</label>
                                <select id="ticket-reply-status" name="status" class="bg-white border border-slate-300 rounded-lg px-3 py-1.5 text-sm text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                                    <option value="answered" selected>Answered (Waiting on Client)</option>
                                    <option value="closed">Closed (Resolved)</option>
                                    <option value="open">Open (Needs more staff review)</option>
                                </select>
                            </div>
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 px-6 rounded-xl shadow-md hover:shadow-lg transition-all">Send Reply</button>
                        </div>
                    </form>
                </div>

                <!-- Replies Thread -->
                <div class="space-y-6">
                    @foreach($ticket->replies as $reply)
                    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden {{ $reply->user->hasRole(['admin', 'super-admin']) ? 'border-l-4 border-l-amber-400' : '' }}">
                        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm {{ $reply->user->hasRole(['admin', 'super-admin']) ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' }}">
                                    {{ substr($reply->user->name, 0, 1) }}
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900">{{ $reply->user->name }}</span>
                                    @if($reply->user->hasRole(['admin', 'super-admin']))
                                    <span class="ml-2 text-xs font-bold text-amber-600 uppercase tracking-wider">Staff</span>
                                    @endif
                                </div>
                            </div>
                            <span class="text-sm text-slate-500 font-medium">{{ $reply->created_at->format('M j, Y H:i') }}</span>
                        </div>
                        <div class="px-6 py-6 text-slate-700 font-medium whitespace-pre-wrap leading-relaxed">{{ $reply->message }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
            
        </div>
    </div>
</x-app-layout>
