<x-app-layout>
    <x-slot name="header">
        Manage Tickets
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 mb-6">
            <form method="GET" action="{{ route('admin.tickets.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-1">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Search Tickets</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Subject, ID, Client..." class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Priority</label>
                    <select name="priority" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Priorities</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    </select>
                </div>
                <div class="flex space-x-2">
                    <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-indigo-500 transition-colors text-sm">Filter</button>
                    @if(request()->anyFilled(['search', 'status', 'priority']))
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
            
            <form method="POST" action="{{ route('admin.tickets.bulk') }}" id="bulk-action-form">
                @csrf
                <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex items-center space-x-4">
                    <span class="text-sm font-bold text-slate-600">Bulk Actions:</span>
                    <select name="action" class="rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                        <option value="">Select Action...</option>
                        <option value="close">Close Tickets</option>
                        <option value="open">Open Tickets</option>
                        <option value="delete">Delete Tickets</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors" onclick="return confirm('Are you sure?');">Apply</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-bold">
                            <tr>
                                <th class="px-6 py-4 font-bold w-10">
                                    <input type="checkbox" id="select-all" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </th>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Subject</th>
                                <th class="px-6 py-4">Client</th>
                                <th class="px-6 py-4">Priority</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Last Updated</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($tickets as $ticket)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $ticket->id }}" class="bulk-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">#{{ $ticket->id }}</td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="font-bold text-slate-900 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ optional($ticket->user)->name ?? 'Deleted User' }}</div>
                                    <div class="text-xs text-slate-500">{{ optional($ticket->user)->email }}</div>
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
                                    @elseif($ticket->status === 'closed')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wide">Closed</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">{{ $ticket->updated_at->diffForHumans() }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="text-indigo-600 hover:text-indigo-900 font-bold text-sm bg-indigo-50 px-3 py-1.5 rounded-lg transition-colors">Manage</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <p class="text-lg font-medium">No tickets found.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            
            <script>
                document.getElementById('select-all').addEventListener('change', function(e) {
                    document.querySelectorAll('.bulk-checkbox').forEach(function(checkbox) {
                        checkbox.checked = e.target.checked;
                    });
                });
            </script>

            @if($tickets->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">{{ $tickets->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
