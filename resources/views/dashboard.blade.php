<x-app-layout>
    <x-slot name="header">
        Welcome back, {{ explode(' ', Auth::user()->name)[0] }}
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Active Services Card -->
            <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-200 p-6 shadow-sm group hover:shadow-md transition-all duration-300">
                <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <svg class="w-24 h-24 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                </div>
                <div class="relative z-10">
                    <h3 class="text-slate-500 text-sm font-bold tracking-wider uppercase mb-2">Active Services</h3>
                    <div class="flex items-baseline space-x-3">
                        <span class="text-4xl font-black text-slate-900" x-data="{ count: 0 }" x-init="let target = {{ $activeServicesCount }}; let i = setInterval(() => { if(count >= target) clearInterval(i); else count++; }, 100);" x-text="count">0</span>
                    </div>
                </div>
            </div>

            <!-- Unpaid Invoices Card -->
            <div class="relative overflow-hidden rounded-2xl bg-white border border-rose-200 p-6 shadow-sm group hover:shadow-md transition-all duration-300">
                <div class="absolute inset-0 bg-gradient-to-br from-rose-50 to-transparent"></div>
                <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <svg class="w-24 h-24 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z" /></svg>
                </div>
                <div class="relative z-10">
                    <h3 class="text-slate-500 text-sm font-bold tracking-wider uppercase mb-2">Unpaid Invoices</h3>
                    <div class="flex items-baseline space-x-3">
                        <span class="text-4xl font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($unpaidInvoicesSum) }}</span>
                        <span class="text-sm text-rose-700 font-medium bg-rose-100 px-2 py-0.5 rounded-full">{{ $unpaidInvoicesCount }} Due</span>
                    </div>
                    @if($unpaidInvoicesCount > 0)
                    <div class="mt-4">
                        <a href="{{ route('client.invoices.index') }}" class="text-xs font-bold text-rose-600 hover:text-rose-700 uppercase tracking-wider flex items-center">
                            Pay Now <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" /></svg>
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Open Tickets Card -->
            <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-200 p-6 shadow-sm group hover:shadow-md transition-all duration-300">
                <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <svg class="w-24 h-24 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                </div>
                <div class="relative z-10">
                    <h3 class="text-slate-500 text-sm font-bold tracking-wider uppercase mb-2">Support Tickets</h3>
                    <div class="flex items-baseline space-x-3">
                        <span class="text-4xl font-black text-slate-900">{{ $openTicketsCount }}</span>
                        <span class="text-sm text-slate-500 font-medium">Open</span>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('client.tickets.create') }}" class="text-xs font-bold text-purple-600 hover:text-purple-700 uppercase tracking-wider flex items-center">
                            Get Help <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" /></svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Available Credit Card -->
            <div class="relative overflow-hidden rounded-2xl bg-white border border-emerald-200 p-6 shadow-sm group hover:shadow-md transition-all duration-300">
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-50 to-transparent"></div>
                <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <svg class="w-24 h-24 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
                <div class="relative z-10">
                    <h3 class="text-slate-500 text-sm font-bold tracking-wider uppercase mb-2">Available Credit</h3>
                    <div class="flex items-baseline space-x-3">
                        <span class="text-4xl font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($availableBalance) }}</span>
                    </div>
                    <div class="mt-4">
                        <a href="#" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 uppercase tracking-wider flex items-center">
                            Add Funds <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" /></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Services Section -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Your Services</h2>
                <a href="#" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">View All</a>
            </div>
            
            <div class="divide-y divide-slate-100">
                @forelse($recentServices as $service)
                <a href="{{ route('client.services.show', $service->id) }}" class="px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition-colors cursor-pointer group block">
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                            @if(optional($service->product)->type == 'domain')
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                            @else
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            @endif
                        </div>
                        <div>
                            <h4 class="text-slate-900 font-bold group-hover:text-indigo-600 transition-colors">{{ optional($service->product)->name ?? 'Custom Service' }}</h4>
                            <p class="text-slate-500 text-sm font-medium">{{ $service->domain ?? 'No Domain Attached' }} <span class="mx-2">•</span> {{ \App\Helpers\CurrencyHelper::format($service->recurring_amount) }}/{{ Str::substr($service->billing_cycle, 0, 2) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-6">
                        @if($service->status === 'active')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                        @elseif($service->status === 'pending')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                        @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">{{ ucfirst($service->status) }}</span>
                        @endif
                        <svg class="w-5 h-5 text-slate-400 group-hover:text-slate-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </div>
                </a>
                @empty
                <div class="px-6 py-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <h3 class="mt-2 text-sm font-bold text-slate-900">No active services</h3>
                    <p class="mt-1 text-sm text-slate-500">Get started by ordering your first hosting package.</p>
                    <div class="mt-6">
                        <a href="{{ route('client.services.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                            <svg class="-ml-0.5 mr-1.5 h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                            </svg>
                            Order New Service
                        </a>
                    </div>
                </div>
                @endforelse
            </div>
        </div>
        <!-- Uptime Monitors Section -->
        @if(isset($monitors) && $monitors->count() > 0)
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Uptime Monitoring Status</h2>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-0 divide-y md:divide-y-0 md:divide-x divide-slate-100">
                @foreach($monitors as $monitor)
                <div class="p-6 hover:bg-slate-50 transition-colors">
                    <div class="flex justify-between items-start mb-4">
                        <div class="truncate pr-4">
                            <h4 class="text-slate-900 font-bold truncate">{{ $monitor->url }}</h4>
                            <p class="text-xs text-slate-500 mt-1">Attached to: {{ optional($monitor->service->product)->name ?? 'Service' }}</p>
                        </div>
                        @if($monitor->status === 'up')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0">UP</span>
                        @elseif($monitor->status === 'down')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 shrink-0">DOWN</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800 shrink-0">{{ strtoupper($monitor->status) }}</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between mt-4 text-xs font-medium">
                        <span class="text-slate-500">Last Checked:</span>
                        <span class="text-slate-700">{{ $monitor->last_checked_at ? $monitor->last_checked_at->diffForHumans() : 'Pending' }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Recent News Section -->
        @if(isset($recentNews) && $recentNews->count() > 0)
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Recent News & Announcements</h2>
                <a href="{{ route('client.knowledgebase.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Knowledgebase</a>
            </div>
            
            <div class="divide-y divide-slate-100">
                @foreach($recentNews as $news)
                <a href="{{ route('client.knowledgebase.show', $news->slug) }}" class="px-6 py-4 hover:bg-slate-50 transition-colors block group">
                    <div class="flex justify-between items-start mb-1">
                        <h4 class="text-slate-900 font-bold group-hover:text-indigo-600 transition-colors">{{ $news->title }}</h4>
                        <span class="text-xs text-slate-500 font-medium">{{ $news->created_at->format('M jS, Y') }}</span>
                    </div>
                    <p class="text-sm text-slate-500 line-clamp-2">{{ Str::limit(strip_tags($news->content), 150) }}</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
