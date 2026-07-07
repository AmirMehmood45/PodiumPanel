<x-app-layout>
    <x-slot name="header">
        Manage Tickets
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 mb-6">
            <form method="GET" action="{{ route('admin.tickets.index') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4 items-end">
                <div class="md:col-span-1">
                    <label for="ticket-search" class="block text-sm font-bold text-slate-700 mb-2">Search Tickets</label>
                    <input id="ticket-search" type="text" name="search" value="{{ request('search') }}" placeholder="Subject, ID, Client..." class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                </div>
                <div>
                    <label for="ticket-status-filter" class="block text-sm font-bold text-slate-700 mb-2">Status</label>
                    <select id="ticket-status-filter" name="status" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>Answered</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <div>
                    <label for="ticket-priority-filter" class="block text-sm font-bold text-slate-700 mb-2">Priority</label>
                    <select id="ticket-priority-filter" name="priority" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Priorities</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    </select>
                </div>
                <div>
                    <label for="ticket-department-filter" class="block text-sm font-bold text-slate-700 mb-2">Department</label>
                    <select id="ticket-department-filter" name="department" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $key => $label)
                            <option value="{{ $key }}" {{ request('department') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ticket-assigned-filter" class="block text-sm font-bold text-slate-700 mb-2">Assigned</label>
                    <select id="ticket-assigned-filter" name="assigned_to" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">Anyone</option>
                        <option value="unassigned" {{ request('assigned_to') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                        @foreach($staffUsers as $staff)
                            <option value="{{ $staff->id }}" {{ (string) request('assigned_to') === (string) $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ticket-sla-filter" class="block text-sm font-bold text-slate-700 mb-2">SLA</label>
                    <select id="ticket-sla-filter" name="sla" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All SLA</option>
                        <option value="pending" {{ request('sla') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="met" {{ request('sla') === 'met' ? 'selected' : '' }}>Met</option>
                        <option value="breached" {{ request('sla') === 'breached' ? 'selected' : '' }}>Breached</option>
                    </select>
                </div>
                <div class="flex space-x-2">
                    <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-indigo-500 transition-colors text-sm">Filter</button>
                    @if(request()->anyFilled(['search', 'status', 'priority', 'department', 'assigned_to', 'sla']))
                        <a href="{{ route('admin.tickets.index') }}" class="w-full text-center bg-slate-200 text-slate-700 rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-slate-300 transition-colors text-sm">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
                <h2 class="text-lg font-bold text-slate-900">Support Queue</h2>
                <a href="{{ route('admin.tickets.export', request()->query()) }}" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    Export CSV
                </a>
            </div>
            
            <form method="POST" action="{{ route('admin.tickets.bulk') }}" id="bulk-action-form" data-confirm="Are you sure you want to perform this bulk action?">
                @csrf
                <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex items-center space-x-4">
                    <span class="text-sm font-bold text-slate-600">Bulk Actions:</span>
                    <label for="ticket-bulk-action" class="sr-only">Bulk ticket action</label>
                    <select id="ticket-bulk-action" name="action" class="rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                        <option value="">Select Action...</option>
                        <option value="close">Close Tickets</option>
                        <option value="open">Open Tickets</option>
                        <option value="delete">Delete Tickets</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors">Apply</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-bold">
                            <tr>
                                <th class="px-6 py-4 font-bold w-10">
                                    <label for="select-all" class="sr-only">Select all tickets</label>
                                    <input type="checkbox" id="select-all" data-check-all-target=".bulk-checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </th>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Subject</th>
                                <th class="px-6 py-4">Client</th>
                                <th class="px-6 py-4">Department</th>
                                <th class="px-6 py-4">Assigned</th>
                                <th class="px-6 py-4">Priority</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">SLA</th>
                                <th class="px-6 py-4">Last Updated</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($tickets as $ticket)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <label for="ticket-select-{{ $ticket->id }}" class="sr-only">Select ticket #{{ $ticket->id }}</label>
                                    <input id="ticket-select-{{ $ticket->id }}" type="checkbox" name="ids[]" value="{{ $ticket->id }}" class="bulk-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">#{{ $ticket->id }}</td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="font-bold text-slate-900 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ optional($ticket->user)->name ?? 'Deleted User' }}</div>
                                    <div class="text-xs text-slate-500">{{ optional($ticket->user)->email }}</div>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-700">{{ $departments[$ticket->department] ?? ucfirst($ticket->department) }}</td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-slate-700">{{ optional($ticket->assignedStaff)->name ?? 'Unassigned' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($ticket->priority === 'high')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-rose-100 text-rose-700 uppercase tracking-wide">High</span>
                                    @elseif($ticket->priority === 'medium')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-700 uppercase tracking-wide">Medium</span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700 uppercase tracking-wide">Low</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($ticket->status === 'open')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200 uppercase tracking-wide">Open</span>
                                    @elseif($ticket->status === 'answered')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200 uppercase tracking-wide">Answered</span>
                                    @elseif($ticket->status === 'closed')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wide">Closed</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($ticket->sla_status === 'breached')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200 uppercase tracking-wide">Breached</span>
                                    @elseif($ticket->sla_status === 'met')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 uppercase tracking-wide">Met</span>
                                    @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-700 border border-sky-200 uppercase tracking-wide">Pending</span>
                                    @endif
                                    @if($ticket->first_response_due_at)
                                    <div class="text-xs text-slate-500 mt-1">First response {{ $ticket->first_response_due_at->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">{{ $ticket->updated_at->diffForHumans() }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="text-indigo-600 hover:text-indigo-900 font-bold text-sm bg-indigo-50 px-3 py-1.5 rounded-lg transition-colors">Manage</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="px-6 py-12 text-center text-slate-500">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <p class="text-lg font-medium">No tickets found.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            
            @if($tickets->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">{{ $tickets->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
