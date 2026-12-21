<x-app-layout>
    <x-slot name="header">
        IP Security (cPHulk)
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Alerts --}}
        @if(session('status'))
            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl font-medium text-sm">
                <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('status') }}
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-center gap-3 bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl font-medium text-sm">
                <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Hero --}}
        <div class="bg-gradient-to-br from-violet-600 to-indigo-700 rounded-2xl shadow-lg p-7 text-white">
            <div class="flex items-start gap-5">
                <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-black">cPHulk IP Security</h1>
                    <p class="text-violet-200 mt-1 text-sm leading-relaxed">
                        cPHulk is cPanel's built-in brute-force protection. Whitelist your IPs to always allow access, or blacklist malicious IPs to permanently block them on your server.
                    </p>
                </div>
            </div>
        </div>

        {{-- Service list --}}
        @if($services->isEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-12 text-center">
                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <h2 class="text-lg font-black text-slate-800 mb-2">No cPanel Services Found</h2>
                <p class="text-sm text-slate-500">You don't have any active cPanel hosting services. cPHulk IP Security is only available for cPanel accounts.</p>
                <a href="{{ route('client.services.index') }}" class="inline-flex items-center gap-2 mt-6 bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-5 py-2.5 rounded-xl shadow transition-all text-sm">
                    View My Services
                </a>
            </div>
        @else
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-slate-500 uppercase tracking-wider px-1">Select a Service to Manage</h2>

                @foreach($services as $service)
                <a href="{{ route('client.services.cphulk', $service->id) }}"
                   class="flex items-center gap-5 bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:border-violet-300 hover:shadow-md transition-all group">

                    <div class="w-12 h-12 bg-violet-50 rounded-xl flex items-center justify-center flex-shrink-0 group-hover:bg-violet-600 transition-colors">
                        <svg class="w-6 h-6 text-violet-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="font-black text-slate-900 text-base truncate">{{ $service->domain }}</div>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="text-xs text-slate-500 font-medium">{{ optional($service->product)->name ?? 'Hosting' }}</span>
                            <span class="text-slate-300">•</span>
                            <span class="text-xs text-slate-500">Server: <strong class="text-slate-700">{{ optional($service->server)->name ?? 'N/A' }}</strong></span>
                            <span class="text-slate-300">•</span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold {{ $service->status === 'active' ? 'text-emerald-600' : 'text-amber-600' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $service->status === 'active' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                {{ ucfirst($service->status) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-violet-600 font-bold text-sm group-hover:gap-3 transition-all">
                        <span class="hidden sm:block">Manage</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </div>
                </a>
                @endforeach
            </div>
        @endif

        {{-- Info box --}}
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex gap-4 text-sm">
            <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="text-amber-800">
                <strong class="font-bold">Tip:</strong> If you're locked out of cPanel or your website, whitelist your current IP immediately. Your current IP is <code class="font-mono font-bold bg-amber-100 px-1.5 py-0.5 rounded">{{ request()->ip() }}</code>.
            </div>
        </div>

    </div>
</x-app-layout>
