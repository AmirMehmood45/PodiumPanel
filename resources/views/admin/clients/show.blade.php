<x-app-layout>
    <x-slot name="header">
        Client Profile: {{ $client->name }}
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Profile -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 text-center">
                    <div class="w-24 h-24 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-3xl font-black mx-auto mb-4">
                        {{ substr($client->name, 0, 1) }}
                    </div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $client->name }}</h2>
                    <p class="text-slate-500 font-medium">{{ $client->email }}</p>
                    <div class="mt-4 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $client->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                        {{ ucfirst($client->status ?? 'active') }} Client
                    </div>
                    <div class="mt-5 flex justify-center gap-2">
                        <a href="{{ route('admin.clients.edit', $client) }}" class="inline-flex items-center bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition-all">Edit</a>
                        @if($client->status !== 'inactive')
                        <form method="POST" action="{{ route('admin.clients.destroy', $client) }}" data-confirm="Deactivate this client?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition-all">Deactivate</button>
                        </form>
                        @endif
                    </div>
                    @if($client->services->where('status', 'active')->isNotEmpty())
                    <div class="mt-4">
                        <a href="{{ route('admin.clients.cphulk', $client->id) }}"
                           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            cPHulk IP Security
                        </a>
                    </div>
                    @endif
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Details</h3>
                    <ul class="space-y-4">
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Company</span>
                            <span class="font-bold text-slate-900">{{ $client->company ?? 'N/A' }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Joined</span>
                            <span class="font-bold text-slate-900">{{ $client->created_at->format('M j, Y') }}</span>
                        </li>
                        <li>
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Total Spend</span>
                            <span class="font-bold text-slate-900">{{ \App\Helpers\CurrencyHelper::format($client->invoices->where('status', 'paid')->sum('total')) }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Right Column: Services, Invoices, Tickets -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Services -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="font-bold text-slate-900">Active Services</h3>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse($client->services as $service)
                        <li class="hover:bg-slate-50 transition-colors block">
                            <a href="{{ route('admin.services.show', $service->id) }}" class="p-4 flex justify-between items-center block">
                                <div>
                                    <div class="font-bold text-indigo-600 hover:text-indigo-800">{{ $service->product->name ?? 'Unknown Product' }}</div>
                                    <div class="text-sm text-slate-500">{{ $service->domain }}</div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                            </a>
                        </li>
                        @empty
                        <li class="p-6 text-center text-slate-500">No active services.</li>
                        @endforelse
                    </ul>
                </div>

                <!-- Recent Invoices -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="font-bold text-slate-900">Recent Invoices</h3>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse($client->invoices->take(5) as $invoice)
                        <li class="p-4 hover:bg-slate-50">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="font-bold text-indigo-600"><a href="{{ route('admin.invoices.show', $invoice) }}">#{{ $invoice->id }} - {{ \App\Helpers\CurrencyHelper::format($invoice->total) }}</a></div>
                                    <div class="text-sm text-slate-500">{{ $invoice->created_at->format('M j, Y') }}</div>
                                </div>
                                <div>
                                    @if($invoice->status === 'paid')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Paid</span>
                                    @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700">{{ ucfirst($invoice->status) }}</span>
                                    @endif
                                </div>
                            </div>
                        </li>
                        @empty
                        <li class="p-6 text-center text-slate-500">No invoices.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
