<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <a href="{{ route('admin.audits.index') }}" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 mb-2 inline-flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Back to Logs
                </a>
                <h1 class="text-2xl font-bold text-slate-900">Audit Detail: {{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</h1>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold uppercase tracking-wide
                    {{ $audit->event === 'created' ? 'bg-emerald-100 text-emerald-700' : 
                       ($audit->event === 'updated' ? 'bg-amber-100 text-amber-700' : 
                       ($audit->event === 'deleted' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700')) }}">
                    {{ $audit->event }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Actor</div>
                <div class="font-bold text-slate-900">{{ $audit->user ? $audit->user->name : 'System / Guest' }}</div>
                @if($audit->user)
                <div class="text-sm text-slate-500">{{ $audit->user->email }}</div>
                @endif
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Date & Time</div>
                <div class="font-bold text-slate-900">{{ $audit->created_at->format('M j, Y') }}</div>
                <div class="text-sm text-slate-500">{{ $audit->created_at->format('H:i:s') }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Client Metadata</div>
                <div class="font-bold text-slate-900 font-mono text-sm">{{ $audit->ip_address ?? 'Unknown IP' }}</div>
                <div class="text-xs text-slate-500 truncate mt-1" title="{{ $audit->user_agent }}">{{ $audit->user_agent ?? 'Unknown Agent' }}</div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h3 class="font-bold text-slate-900">Data Changes</h3>
            </div>
            <div class="p-0">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3 font-bold text-slate-500 text-xs uppercase tracking-wider w-1/4">Field</th>
                            <th class="px-6 py-3 font-bold text-slate-500 text-xs uppercase tracking-wider w-3/8">Old Value</th>
                            <th class="px-6 py-3 font-bold text-slate-500 text-xs uppercase tracking-wider w-3/8">New Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php
                            $oldValues = $audit->old_values ?? [];
                            $newValues = $audit->new_values ?? [];
                            $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
                        @endphp
                        
                        @forelse($allKeys as $key)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-mono text-xs font-bold text-slate-700 bg-slate-50/50">
                                {{ $key }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-rose-600 bg-rose-50/30 break-all">
                                {{ is_array($oldValues[$key] ?? null) ? json_encode($oldValues[$key]) : ($oldValues[$key] ?? '—') }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-emerald-600 bg-emerald-50/30 break-all">
                                {{ is_array($newValues[$key] ?? null) ? json_encode($newValues[$key]) : ($newValues[$key] ?? '—') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-slate-500">
                                No attribute changes recorded.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
