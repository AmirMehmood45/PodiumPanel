<x-app-layout>
    <x-slot name="header">
        cPHulk IP Security — {{ $client->name }}
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('admin.clients.index') }}" class="hover:text-indigo-600 font-medium">Clients</a>
            <span>/</span>
            <a href="{{ route('admin.clients.show', $client->id) }}" class="hover:text-indigo-600 font-medium">{{ $client->name }}</a>
            <span>/</span>
            <span class="text-slate-900 font-semibold">cPHulk IP Security</span>
        </nav>

        {{-- Alerts --}}
        @if(session('status'))
            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl font-medium text-sm shadow-sm">
                <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('status') }}
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-center gap-3 bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl font-medium text-sm shadow-sm">
                <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Header --}}
        <div class="bg-gradient-to-br from-slate-800 to-indigo-900 rounded-2xl shadow-lg p-6 text-white flex flex-col md:flex-row md:items-center gap-4">
            <div class="w-14 h-14 bg-white/15 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <div class="flex-1">
                <h1 class="text-xl font-black">cPHulk IP Security Management</h1>
                <p class="text-slate-300 text-sm mt-1">Manage whitelist &amp; blacklist entries for <strong class="text-white">{{ $client->name }}</strong> ({{ $client->email }}) across all their cPanel servers.</p>
            </div>
            <a href="{{ route('admin.clients.show', $client->id) }}"
               class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-sm font-bold px-4 py-2.5 rounded-xl transition-all whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Client
            </a>
        </div>

        {{-- Per-service tabs if multiple services --}}
        @foreach($servicesWithLists as $entry)
        @php
            $service   = $entry['service'];
            $whitelist = $entry['whitelist'];
            $blacklist = $entry['blacklist'];
        @endphp

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">

            {{-- Service header bar --}}
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-center gap-3 flex-1">
                    <div class="w-9 h-9 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>
                    </div>
                    <div>
                        <div class="font-black text-slate-900">{{ $service->domain }}</div>
                        <div class="text-xs text-slate-500">
                            Server: <span class="font-semibold text-slate-700">{{ optional($service->server)->name ?? 'N/A' }}</span>
                            &bull; Status: <span class="font-semibold {{ $service->status === 'active' ? 'text-emerald-600' : 'text-rose-600' }}">{{ ucfirst($service->status) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">

                {{-- ===== WHITELIST ===== --}}
                <div>
                    <div class="px-6 py-4 border-b border-emerald-100 bg-emerald-50/40 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 bg-emerald-100 rounded-lg flex items-center justify-center">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <h3 class="font-black text-emerald-900 text-sm">Whitelist</h3>
                        </div>
                        <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2 py-0.5 rounded-full">{{ count($whitelist) }}</span>
                    </div>

                    {{-- Add to whitelist --}}
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <form action="{{ route('admin.clients.cphulk.action', $client->id) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="action" value="add_whitelist">
                            <input type="hidden" name="service_id" value="{{ $service->id }}">
                            <input type="text" name="ip_address" placeholder="Enter IP address"
                                   class="flex-1 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 shadow-sm font-mono"
                                   required>
                            <button type="submit"
                                    class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2 px-3 rounded-xl text-sm shadow transition-all whitespace-nowrap">
                                + Whitelist
                            </button>
                        </form>
                    </div>

                    @if(count($whitelist) > 0)
                        <div class="overflow-y-auto max-h-64">
                            <ul class="divide-y divide-slate-100">
                                @foreach($whitelist as $record)
                                @php $ip = $record['IP'] ?? $record['ip'] ?? ''; @endphp
                                <li class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                    <div>
                                        <div class="font-mono font-bold text-slate-800 text-sm">{{ $ip }}</div>
                                        @if(!empty($record['COMMENT']))
                                            <div class="text-xs text-slate-400">{{ $record['COMMENT'] }}</div>
                                        @endif
                                        <div class="text-xs text-slate-400">{{ $record['LOGINTIME'] ?? 'N/A' }}</div>
                                    </div>
                                    <form action="{{ route('admin.clients.cphulk.action', $client->id) }}" method="POST"
                                          onsubmit="return confirm('Remove {{ $ip }} from whitelist?');">
                                        @csrf
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="service_id" value="{{ $service->id }}">
                                        <input type="hidden" name="list_name" value="white">
                                        <input type="hidden" name="ip_address" value="{{ $ip }}">
                                        <button type="submit"
                                                class="w-7 h-7 rounded-full bg-rose-50 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all"
                                                title="Remove">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </form>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="py-8 text-center text-slate-400 text-sm">No whitelisted IPs.</div>
                    @endif
                </div>

                {{-- ===== BLACKLIST ===== --}}
                <div>
                    <div class="px-6 py-4 border-b border-rose-100 bg-rose-50/40 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 bg-rose-100 rounded-lg flex items-center justify-center">
                                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            </div>
                            <h3 class="font-black text-rose-900 text-sm">Blacklist</h3>
                        </div>
                        <span class="bg-rose-100 text-rose-700 text-xs font-bold px-2 py-0.5 rounded-full">{{ count($blacklist) }}</span>
                    </div>

                    {{-- Add to blacklist --}}
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <form action="{{ route('admin.clients.cphulk.action', $client->id) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="action" value="add_blacklist">
                            <input type="hidden" name="service_id" value="{{ $service->id }}">
                            <input type="text" name="ip_address" placeholder="Enter IP address"
                                   class="flex-1 rounded-xl border-slate-300 text-sm focus:border-rose-500 focus:ring-rose-500 shadow-sm font-mono"
                                   required>
                            <button type="submit"
                                    class="bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 px-3 rounded-xl text-sm shadow transition-all whitespace-nowrap">
                                + Blacklist
                            </button>
                        </form>
                    </div>

                    @if(count($blacklist) > 0)
                        <div class="overflow-y-auto max-h-64">
                            <ul class="divide-y divide-slate-100">
                                @foreach($blacklist as $record)
                                @php $ip = $record['IP'] ?? $record['ip'] ?? ''; @endphp
                                <li class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                    <div>
                                        <div class="font-mono font-bold text-slate-800 text-sm">{{ $ip }}</div>
                                        @if(!empty($record['COMMENT']))
                                            <div class="text-xs text-slate-400">{{ $record['COMMENT'] }}</div>
                                        @endif
                                        <div class="text-xs text-slate-400">{{ $record['LOGINTIME'] ?? 'N/A' }}</div>
                                    </div>
                                    <form action="{{ route('admin.clients.cphulk.action', $client->id) }}" method="POST"
                                          onsubmit="return confirm('Remove {{ $ip }} from blacklist?');">
                                        @csrf
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="service_id" value="{{ $service->id }}">
                                        <input type="hidden" name="list_name" value="black">
                                        <input type="hidden" name="ip_address" value="{{ $ip }}">
                                        <button type="submit"
                                                class="w-7 h-7 rounded-full bg-rose-50 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all"
                                                title="Remove">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </form>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="py-8 text-center text-slate-400 text-sm">No blacklisted IPs.</div>
                    @endif
                </div>

            </div>
        </div>
        @endforeach

    </div>
</x-app-layout>
