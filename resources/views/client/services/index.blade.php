<x-app-layout>
    <x-slot name="header">
        My Services
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex flex-col md:flex-row justify-between items-start md:items-center bg-slate-50/50 gap-4">
                <div class="flex items-center gap-4">
                    <h2 class="text-lg font-bold text-slate-900">Your Services</h2>
                    <a href="{{ route('client.services.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors">Order New Service</a>
                </div>
                <form method="GET" action="{{ route('client.services.index') }}" class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
                    <label for="service-search" class="sr-only">Search services</label>
                    <input id="service-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search domain/product" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <label for="service-status" class="sr-only">Service status</label>
                    <select id="service-status" name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    <button type="submit" class="bg-white px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">Filter</button>
                </form>
            </div>
            
            <div class="divide-y divide-slate-100">
                @forelse($services as $service)
                <div class="px-6 py-6 flex flex-col sm:flex-row sm:items-center justify-between hover:bg-slate-50 transition-colors group gap-4">
                    <div class="flex items-center space-x-4">
                        <div class="w-14 h-14 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                            @if(optional($service->product)->type == 'domain')
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                            @else
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            @endif
                        </div>
                        <div>
                            <h4 class="text-slate-900 font-bold text-lg group-hover:text-indigo-600 transition-colors">{{ optional($service->product)->name ?? 'Custom Service' }}</h4>
                            <p class="text-slate-500 font-medium">{{ $service->domain ?? 'No Domain Attached' }}</p>
                            <div class="mt-1 flex items-center space-x-4 text-sm text-slate-500">
                                <span>Next Due: <strong class="text-slate-700">{{ \Carbon\Carbon::parse($service->next_due_date)->format('M d, Y') }}</strong></span>
                                <span>Cycle: <strong class="text-slate-700">{{ ucfirst($service->billing_cycle) }}</strong></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:items-end space-y-3">
                        <div class="flex items-center space-x-3">
                            <span class="text-lg font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($service->recurring_amount) }}</span>
                            @if($service->status === 'active')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                            @elseif($service->status === 'pending')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                            @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">{{ ucfirst($service->status) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('client.services.show', $service->id) }}" class="text-indigo-600 hover:text-indigo-700 text-sm font-bold uppercase tracking-wider flex items-center transition-colors">
                            Manage Service <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-6 py-12 text-center">
                    <h3 class="mt-2 text-sm font-bold text-slate-900">No services found</h3>
                    <p class="mt-1 text-sm text-slate-500">You do not have any active or pending services.</p>
                </div>
                @endforelse
            </div>
            
            @if($services->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $services->links() }}
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
