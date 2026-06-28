<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.servers.index') }}" class="text-slate-500 hover:text-slate-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">cPHulk Management</h1>
                <p class="text-sm text-slate-500 mt-1">Managing brute force protection for <span class="font-bold text-slate-700">{{ $server->name }}</span> ({{ $server->hostname }})</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        @if(session('status'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-sm font-bold flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                {{ session('status') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-sm font-bold flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-3 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-sm font-bold shadow-sm">
                <div class="flex items-center mb-2">
                    <svg class="w-5 h-5 mr-2 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Please fix the following errors:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 ml-2 text-rose-700 font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Column: Status & Blacklist -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Status Card -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 md:p-8 flex items-center justify-between">
                    <div class="flex items-center gap-5">
                        <div class="w-14 h-14 rounded-full {{ $cphulkStatus ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }} flex items-center justify-center flex-shrink-0 shadow-inner">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-black text-slate-900">cPHulk Status</h2>
                            <p class="text-sm text-slate-500 mt-1">cPHulk Brute Force Protection is currently 
                                @if($cphulkStatus)
                                    <span class="font-bold text-emerald-600">Enabled</span>
                                @else
                                    <span class="font-bold text-rose-600">Disabled</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div>
                        <form action="{{ route('admin.servers.cphulk.action', $server->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to flush all temporary blocks from cPHulk?');">
                            @csrf
                            <input type="hidden" name="action" value="flush">
                            <button type="submit" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 px-5 rounded-xl text-sm transition-all shadow-sm flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                Flush History
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Blacklist -->
                <div class="bg-white border border-rose-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-rose-100 flex justify-between items-center bg-rose-50/50">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-rose-200 flex items-center justify-center text-rose-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                            </div>
                            <h2 class="text-lg font-bold text-rose-900">Blacklisted IPs</h2>
                        </div>
                        <span class="bg-rose-100 text-rose-800 text-xs font-bold px-2.5 py-1 rounded-full">{{ count($blackList) }} IPs</span>
                    </div>
                    
                    <div class="p-6 border-b border-slate-100 bg-slate-50">
                        <form action="{{ route('admin.servers.cphulk.action', $server->id) }}" method="POST" class="flex gap-3">
                            @csrf
                            <input type="hidden" name="action" value="add_blacklist">
                            <input type="text" name="ip_address" placeholder="Enter IP Address (e.g. 192.168.1.10)" required class="flex-1 rounded-xl border-slate-300 text-sm focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                            <button type="submit" class="bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 px-5 rounded-xl text-sm shadow-md transition-all whitespace-nowrap">Add to Blacklist</button>
                        </form>
                    </div>

                    @if(count($blackList) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-white">
                                    <tr>
                                        <th class="px-6 py-3 text-left font-bold text-slate-500 uppercase tracking-wider text-xs">IP Address</th>
                                        <th class="px-6 py-3 text-left font-bold text-slate-500 uppercase tracking-wider text-xs">Date Added</th>
                                        <th class="px-6 py-3 text-right font-bold text-slate-500 uppercase tracking-wider text-xs">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($blackList as $record)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 font-mono font-bold text-slate-800">{{ $record['IP'] ?? $record['ip'] ?? 'Unknown' }}</td>
                                        <td class="px-6 py-4 text-slate-500">{{ $record['LOGINTIME'] ?? $record['logintime'] ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <form action="{{ route('admin.servers.cphulk.action', $server->id) }}" method="POST" onsubmit="return confirm('Remove IP from blacklist?');">
                                                @csrf
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="list_name" value="black">
                                                <input type="hidden" name="ip_address" value="{{ $record['IP'] ?? $record['ip'] ?? '' }}">
                                                <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold text-xs uppercase tracking-wider">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12 px-6">
                            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-dashed border-slate-300">
                                <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <h3 class="font-bold text-slate-900 mb-1">No Blacklisted IPs</h3>
                            <p class="text-sm text-slate-500">You currently don't have any IP addresses on the blacklist.</p>
                        </div>
                    @endif
                </div>

            </div>

            <!-- Right Column: Whitelist -->
            <div class="space-y-8">
                
                <div class="bg-white border border-emerald-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-emerald-100 flex justify-between items-center bg-emerald-50/50">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-emerald-200 flex items-center justify-center text-emerald-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <h2 class="text-lg font-bold text-emerald-900">Whitelisted IPs</h2>
                        </div>
                        <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-1 rounded-full">{{ count($whiteList) }} IPs</span>
                    </div>
                    
                    <div class="p-6 border-b border-slate-100 bg-slate-50">
                        <form action="{{ route('admin.servers.cphulk.action', $server->id) }}" method="POST" class="flex flex-col gap-3">
                            @csrf
                            <input type="hidden" name="action" value="add_whitelist">
                            <input type="text" name="ip_address" placeholder="Enter IP Address" required class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2.5 px-5 rounded-xl text-sm shadow-md transition-all">Add to Whitelist</button>
                        </form>
                    </div>

                    @if(count($whiteList) > 0)
                        <div class="overflow-y-auto max-h-[500px]">
                            <ul class="divide-y divide-slate-100">
                                @foreach($whiteList as $record)
                                <li class="p-4 hover:bg-slate-50 transition-colors flex items-center justify-between">
                                    <div>
                                        <div class="font-mono font-bold text-slate-800">{{ $record['IP'] ?? $record['ip'] ?? 'Unknown' }}</div>
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $record['LOGINTIME'] ?? $record['logintime'] ?? 'N/A' }}</div>
                                    </div>
                                    <form action="{{ route('admin.servers.cphulk.action', $server->id) }}" method="POST" onsubmit="return confirm('Remove IP from whitelist?');">
                                        @csrf
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="list_name" value="white">
                                        <input type="hidden" name="ip_address" value="{{ $record['IP'] ?? $record['ip'] ?? '' }}">
                                        <button type="submit" class="w-8 h-8 rounded-full bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="text-center py-10 px-6">
                            <p class="text-sm text-slate-500">No whitelisted IPs.</p>
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
