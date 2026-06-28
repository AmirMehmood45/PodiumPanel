<x-app-layout>
    <x-slot name="header">
        Manage Servers
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif
        
        @if ($errors->any())
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Configured Servers</h2>
                <a href="{{ route('admin.servers.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors">Add Server</a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 font-bold">Name / Hostname</th>
                            <th class="px-6 py-4 font-bold">IP Address</th>
                            <th class="px-6 py-4 font-bold">Usage</th>
                            <th class="px-6 py-4 font-bold">Status</th>
                            <th class="px-6 py-4 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($servers as $server)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ $server->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $server->hostname }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-700">
                                {{ $server->ip_address }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    @php
                                        $percent = ($server->max_accounts > 0) ? round(($server->active_accounts / $server->max_accounts) * 100) : 0;
                                        $colorClass = $percent > 85 ? 'bg-rose-500' : ($percent > 70 ? 'bg-amber-500' : 'bg-emerald-500');
                                    @endphp
                                    <div class="w-24 h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div class="h-full {{ $colorClass }}" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-slate-600">{{ $server->active_accounts }} / {{ $server->max_accounts }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($server->status === 'active')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                                @elseif($server->status === 'maintenance')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Maintenance</span>
                                @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">{{ ucfirst($server->status) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <form action="{{ route('admin.servers.sync-accounts', $server) }}" method="POST" class="inline" onsubmit="return confirm('Syncing accounts will import any existing WHM accounts into the billing system. This might take a few moments. Continue?')">
                                    @csrf
                                    <button type="submit" class="text-sky-600 hover:text-sky-700 text-xs font-bold uppercase tracking-wider">Sync</button>
                                </form>
                                @if($server->type === 'cpanel')
                                <a href="{{ route('admin.servers.cphulk', $server) }}" class="text-emerald-600 hover:text-emerald-700 text-xs font-bold uppercase tracking-wider">cPHulk</a>
                                @endif
                                <a href="{{ route('admin.servers.edit', $server) }}" class="text-indigo-600 hover:text-indigo-700 text-xs font-bold uppercase tracking-wider">Edit</a>
                                <form action="{{ route('admin.servers.destroy', $server) }}" method="POST" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" onclick="return confirm('Are you sure you want to delete this server?')" class="text-rose-600 hover:text-rose-700 text-xs font-bold uppercase tracking-wider">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No servers configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($servers->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">{{ $servers->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
