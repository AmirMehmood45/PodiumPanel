<x-app-layout>
    <x-slot name="header">
        Support Center
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center gap-4">
                    <h2 class="text-lg font-bold text-slate-900">Your Support Tickets</h2>
                    <a href="{{ route('client.tickets.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">Open New Ticket</a>
                </div>
                <form method="GET" action="{{ route('client.tickets.index') }}" class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
                    <label for="ticket-search" class="sr-only">Search tickets</label>
                    <input id="ticket-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search tickets" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <label for="ticket-status" class="sr-only">Ticket status</label>
                    <select id="ticket-status" name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>Answered</option>
                        <option value="customer_reply" {{ request('status') === 'customer_reply' ? 'selected' : '' }}>Customer Reply</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                    <button type="submit" class="bg-white px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">Filter</button>
                </form>
            </div>
            
            <div class="divide-y divide-slate-100">
                @forelse($tickets as $ticket)
                <a href="{{ route('client.tickets.show', $ticket) }}" class="block px-6 py-5 hover:bg-slate-50 transition-colors cursor-pointer group flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-slate-900 font-bold text-lg mb-1 group-hover:text-indigo-600 transition-colors">
                            <span class="text-slate-400 font-medium mr-2">#{{ $ticket->id }}</span>{{ $ticket->subject }}
                        </h4>
                        <div class="flex items-center space-x-4 text-sm text-slate-500">
                            <span>Department: <strong class="text-slate-700">{{ ucfirst($ticket->department) }}</strong></span>
                            <span>Last Updated: <strong class="text-slate-700">{{ \Carbon\Carbon::parse($ticket->updated_at)->diffForHumans() }}</strong></span>
                            @if($ticket->first_response_due_at && !$ticket->first_responded_at && $ticket->status !== 'closed')
                            <span>First Response: <strong class="text-slate-700">{{ $ticket->first_response_due_at->diffForHumans() }}</strong></span>
                            @endif
                        </div>
                    </div>
                    <div>
                        @if($ticket->status === 'open')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200">Open</span>
                        @elseif($ticket->status === 'answered')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Answered</span>
                        @elseif($ticket->status === 'closed')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">Closed</span>
                        @endif
                    </div>
                </a>
                @empty
                <div class="px-6 py-12 text-center">
                    <h3 class="mt-2 text-sm font-bold text-slate-900">No support tickets</h3>
                    <p class="mt-1 text-sm text-slate-500">You don't have any active support requests.</p>
                </div>
                @endforelse
            </div>

            @if($tickets->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $tickets->links() }}
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
