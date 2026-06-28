<x-app-layout>
    <x-slot name="header">
        IP Security (cPHulk) — {{ $service->domain }}
    </x-slot>

    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('client.services.index') }}" class="hover:text-indigo-600 font-medium">My Services</a>
            <span>/</span>
            <a href="{{ route('client.services.show', $service->id) }}" class="hover:text-indigo-600 font-medium">{{ $service->domain }}</a>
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

        {{-- Header card --}}
        <div class="bg-gradient-to-br from-indigo-600 to-violet-700 rounded-2xl shadow-lg p-6 text-white flex flex-col md:flex-row md:items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <div class="flex-1">
                <h1 class="text-xl font-black">cPHulk Brute-Force Protection</h1>
                <p class="text-indigo-200 text-sm mt-1">Manage which IP addresses are allowed or blocked on the cPanel server for <strong>{{ $service->domain }}</strong>.</p>
            </div>
            <div class="bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-sm">
                <div class="text-indigo-200 text-xs font-bold uppercase tracking-wider mb-1">Your Current IP</div>
                <div class="font-mono font-bold text-white text-base">{{ $clientIp }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- ===== WHITELIST ===== --}}
            <div class="bg-white border border-emerald-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-emerald-100 flex items-center justify-between bg-emerald-50/60">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 bg-emerald-100 rounded-xl flex items-center justify-center">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h2 class="font-black text-emerald-900">Whitelist</h2>
                            <p class="text-xs text-emerald-600">Always-allowed IP addresses</p>
                        </div>
                    </div>
                    <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full">{{ count($whitelist) }} IPs</span>
                </div>

                {{-- Add to whitelist --}}
                <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                    <form action="{{ route('client.services.cphulk.action', $service->id) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="action" value="add_whitelist">
                        <input type="text" name="ip_address" placeholder="{{ $clientIp }}" value="{{ $clientIp }}"
                               class="flex-1 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 shadow-sm font-mono"
                               required>
                        <button type="submit"
                                class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2 px-4 rounded-xl text-sm shadow transition-all whitespace-nowrap">
                            + Whitelist
                        </button>
                    </form>
                </div>

                {{-- Whitelist table --}}
                @if(count($whitelist) > 0)
                    <div class="overflow-y-auto max-h-80">
                        <ul class="divide-y divide-slate-100">
                            @foreach($whitelist as $record)
                            @php $ip = $record['IP'] ?? $record['ip'] ?? ''; @endphp
                            <li class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                <div>
                                    <div class="font-mono font-bold text-slate-800 text-sm">{{ $ip }}</div>
                                    @if(!empty($record['COMMENT']))
                                        <div class="text-xs text-slate-400 mt-0.5">{{ $record['COMMENT'] }}</div>
                                    @endif
                                    <div class="text-xs text-slate-400">{{ $record['LOGINTIME'] ?? 'N/A' }}</div>
                                </div>
                                <form action="{{ route('client.services.cphulk.action', $service->id) }}" method="POST"
                                      onsubmit="return confirm('Remove {{ $ip }} from whitelist?');">
                                    @csrf
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="list_name" value="white">
                                    <input type="hidden" name="ip_address" value="{{ $ip }}">
                                    <button type="submit"
                                            class="w-8 h-8 rounded-full bg-rose-50 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all"
                                            title="Remove">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </form>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="text-center py-10 px-6">
                        <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <p class="text-sm text-slate-500 font-medium">No whitelisted IPs yet.</p>
                        <p class="text-xs text-slate-400 mt-1">Add your IP above to always allow access.</p>
                    </div>
                @endif
            </div>

            {{-- ===== BLACKLIST ===== --}}
            <div class="bg-white border border-rose-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-rose-100 flex items-center justify-between bg-rose-50/60">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 bg-rose-100 rounded-xl flex items-center justify-center">
                            <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        </div>
                        <div>
                            <h2 class="font-black text-rose-900">Blacklist</h2>
                            <p class="text-xs text-rose-600">Permanently blocked IP addresses</p>
                        </div>
                    </div>
                    <span class="bg-rose-100 text-rose-700 text-xs font-bold px-2.5 py-1 rounded-full">{{ count($blacklist) }} IPs</span>
                </div>

                {{-- Add to blacklist --}}
                <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                    <form action="{{ route('client.services.cphulk.action', $service->id) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="action" value="add_blacklist">
                        <input type="text" name="ip_address" placeholder="e.g. 1.2.3.4"
                               class="flex-1 rounded-xl border-slate-300 text-sm focus:border-rose-500 focus:ring-rose-500 shadow-sm font-mono"
                               required>
                        <button type="submit"
                                class="bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 px-4 rounded-xl text-sm shadow transition-all whitespace-nowrap">
                            + Blacklist
                        </button>
                    </form>
                </div>

                {{-- Blacklist table --}}
                @if(count($blacklist) > 0)
                    <div class="overflow-y-auto max-h-80">
                        <ul class="divide-y divide-slate-100">
                            @foreach($blacklist as $record)
                            @php $ip = $record['IP'] ?? $record['ip'] ?? ''; @endphp
                            <li class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                <div>
                                    <div class="font-mono font-bold text-slate-800 text-sm">{{ $ip }}</div>
                                    @if(!empty($record['COMMENT']))
                                        <div class="text-xs text-slate-400 mt-0.5">{{ $record['COMMENT'] }}</div>
                                    @endif
                                    <div class="text-xs text-slate-400">{{ $record['LOGINTIME'] ?? 'N/A' }}</div>
                                </div>
                                <form action="{{ route('client.services.cphulk.action', $service->id) }}" method="POST"
                                      onsubmit="return confirm('Remove {{ $ip }} from blacklist?');">
                                    @csrf
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="list_name" value="black">
                                    <input type="hidden" name="ip_address" value="{{ $ip }}">
                                    <button type="submit"
                                            class="w-8 h-8 rounded-full bg-rose-50 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all"
                                            title="Remove">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </form>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="text-center py-10 px-6">
                        <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <p class="text-sm text-slate-500 font-medium">No blacklisted IPs.</p>
                        <p class="text-xs text-slate-400 mt-1">Block malicious IPs to protect your server.</p>
                    </div>
                @endif
            </div>

        </div>

        {{-- Info box --}}
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex gap-4 text-sm">
            <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="text-amber-800">
                <strong class="font-bold">About cPHulk:</strong> cPHulk is cPanel's built-in brute-force protection system. Whitelisted IPs always have access to your server, while blacklisted IPs are permanently blocked. Changes apply immediately on the server.
            </div>
        </div>

        <div class="text-center">
            <a href="{{ route('client.services.show', $service->id) }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-indigo-600 text-sm font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Service Details
            </a>
        </div>

    </div>
</x-app-layout>
