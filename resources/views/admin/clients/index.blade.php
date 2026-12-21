<x-app-layout>
    <x-slot name="header">
        Manage Clients
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 mb-6">
            <form method="GET" action="{{ route('admin.clients.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-3">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Search Clients</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, Email, or Company" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                </div>
                <div class="flex space-x-2">
                    <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-indigo-500 transition-colors text-sm">Search</button>
                    @if(request()->filled('search'))
                        <a href="{{ route('admin.clients.index') }}" class="w-full text-center bg-slate-200 text-slate-700 rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-slate-300 transition-colors text-sm">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
                <h2 class="text-lg font-bold text-slate-900">Registered Clients</h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.clients.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">Add Client</a>
                    <a href="{{ route('admin.clients.export', request()->query()) }}" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        Export CSV
                    </a>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.clients.bulk') }}" id="bulk-action-form" data-confirm="Deactivate the selected clients?">
                @csrf
                <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex items-center space-x-4">
                    <span class="text-sm font-bold text-slate-600">Bulk Actions:</span>
                    <select name="action" class="rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                        <option value="">Select Action...</option>
                        <option value="deactivate">Deactivate Clients</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors">Apply</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-bold">
                            <tr>
                                <th class="px-6 py-4 font-bold w-10">
                                    <input type="checkbox" id="select-all" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" data-check-all-target=".bulk-checkbox">
                                </th>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Client Details</th>
                                <th class="px-6 py-4">Company</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Join Date</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($clients as $client)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $client->id }}" class="bulk-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">#{{ $client->id }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-indigo-600"><a href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a></div>
                                    <div class="text-xs text-slate-500">{{ $client->email }}</div>
                                </td>
                                <td class="px-6 py-4 font-medium">{{ $client->company ?: '-' }}</td>
                                <td class="px-6 py-4">
                                    @if($client->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wide">Active</span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700 uppercase tracking-wide">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">{{ $client->created_at->format('M j, Y') }}</td>
                                <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('admin.clients.edit', $client) }}" class="text-slate-700 hover:text-slate-900 font-bold text-sm bg-slate-100 px-3 py-1.5 rounded-lg transition-colors">Edit</a>
                                    <a href="{{ route('admin.clients.show', $client) }}" class="text-indigo-600 hover:text-indigo-900 font-bold text-sm bg-indigo-50 px-3 py-1.5 rounded-lg transition-colors">Manage</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                    <p class="text-lg font-medium">No clients found.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if($clients->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">{{ $clients->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
