<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">System Activity Logs</h1>
                <p class="mt-1 text-sm text-slate-500">Comprehensive audit trail for all platform actions.</p>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <form method="GET" action="{{ route('admin.audits.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1">Event Type</label>
                        <select name="event" class="rounded-lg border-slate-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm w-48">
                            <option value="">All Events</option>
                            <option value="created" {{ request('event') == 'created' ? 'selected' : '' }}>Created</option>
                            <option value="updated" {{ request('event') == 'updated' ? 'selected' : '' }}>Updated</option>
                            <option value="deleted" {{ request('event') == 'deleted' ? 'selected' : '' }}>Deleted</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1">Model / Resource</label>
                        <input type="text" name="auditable_type" value="{{ request('auditable_type') }}" placeholder="e.g. Invoice" class="rounded-lg border-slate-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm w-48">
                    </div>
                    <div>
                        <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors">
                            Filter Logs
                        </button>
                        <a href="{{ route('admin.audits.index') }}" class="ml-2 text-sm text-slate-500 hover:text-slate-700">Clear</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-bold">
                        <tr>
                            <th class="px-6 py-4">Timestamp</th>
                            <th class="px-6 py-4">User</th>
                            <th class="px-6 py-4">Event</th>
                            <th class="px-6 py-4">Resource</th>
                            <th class="px-6 py-4">IP Address</th>
                            <th class="px-6 py-4 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($audits as $audit)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-medium">
                                {{ $audit->created_at->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="px-6 py-4">
                                @if($audit->user)
                                <div class="font-bold text-slate-900">{{ $audit->user->name }}</div>
                                <div class="text-xs text-slate-500">{{ $audit->user->email }}</div>
                                @else
                                <span class="text-slate-400 italic">System / Guest</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($audit->event === 'created')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wide">Created</span>
                                @elseif($audit->event === 'updated')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-700 uppercase tracking-wide">Updated</span>
                                @elseif($audit->event === 'deleted')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-rose-100 text-rose-700 uppercase tracking-wide">Deleted</span>
                                @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700 uppercase tracking-wide">{{ $audit->event }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ class_basename($audit->auditable_type) }}</div>
                                <div class="text-xs text-slate-500">ID: {{ $audit->auditable_id }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-500">
                                {{ $audit->ip_address ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.audits.show', $audit) }}" class="text-indigo-600 hover:text-indigo-900 font-bold text-sm bg-indigo-50 px-3 py-1.5 rounded-lg transition-colors">Inspect</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                <p class="text-lg font-medium">No activity logs found.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($audits->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">{{ $audits->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
