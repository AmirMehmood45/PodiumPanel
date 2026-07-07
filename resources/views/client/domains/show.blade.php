<x-app-layout>
    <x-slot name="header">
        Domain Details
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        @if(session('status') || session('success'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-lg border border-emerald-100 font-medium">
            {{ session('status') ?? session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-lg border border-rose-100 font-medium">
            {{ session('error') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('client.domains.index') }}" class="text-slate-400 hover:text-indigo-600 transition-colors" aria-label="Back to domains">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                        </a>
                        <h2 class="text-xl font-bold text-slate-900 truncate">{{ $domain->domain_name }}</h2>
                    </div>
                    <p class="text-sm text-slate-500 mt-2">Registrar: {{ $domain->registrar ? ucfirst($domain->registrar) : 'Pending assignment' }}</p>
                </div>
                @if($domain->status === 'active')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                @elseif($domain->status === 'pending' || $domain->status === 'pending_transfer')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-rose-100 text-rose-700 border border-rose-200">{{ ucfirst($domain->status) }}</span>
                @endif
            </div>

            <div class="p-5 sm:p-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @if($domain->status === 'pending_transfer' || filled($domain->transfer_status))
                            <div class="sm:col-span-2 rounded-lg border border-amber-200 bg-amber-50 p-4">
                                <div class="text-xs font-bold text-amber-700 uppercase tracking-wide">Transfer Status</div>
                                <div class="mt-2 text-base font-bold text-amber-900">{{ ucfirst(str_replace('_', ' ', $domain->transfer_status ?? 'pending')) }}</div>
                                <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm text-amber-800">
                                    <div>Requested: {{ $domain->transfer_requested_at ? $domain->transfer_requested_at->format('M j, Y') : 'Awaiting payment' }}</div>
                                    <div>Last checked: {{ $domain->transfer_last_checked_at ? $domain->transfer_last_checked_at->format('M j, Y H:i') : '-' }}</div>
                                    <div>Completed: {{ $domain->transfer_completed_at ? $domain->transfer_completed_at->format('M j, Y') : '-' }}</div>
                                </div>
                                @if($domain->transfer_failure_reason)
                                    <p class="mt-3 text-sm font-semibold text-rose-700">{{ $domain->transfer_failure_reason }}</p>
                                @endif
                            </div>
                            @endif
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Registration Date</div>
                                <div class="mt-2 text-base font-bold text-slate-900">{{ $domain->registration_date ? $domain->registration_date->format('M j, Y') : 'Pending' }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Expiry Date</div>
                                <div class="mt-2 text-base font-bold text-slate-900">{{ $domain->expiry_date ? $domain->expiry_date->format('M j, Y') : 'Pending' }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Recurring Amount</div>
                                <div class="mt-2 text-base font-bold text-slate-900">{{ \App\Helpers\CurrencyHelper::format($domain->recurring_amount) }} / year</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Auto Renew</div>
                                <div class="mt-2 text-base font-bold {{ $domain->auto_renew ? 'text-emerald-700' : 'text-slate-600' }}">{{ $domain->auto_renew ? 'Enabled' : 'Disabled' }}</div>
                            </div>
                        </div>

                        <div class="rounded-lg border border-slate-200 overflow-hidden">
                            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-4">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Nameservers</h3>
                                    <p class="text-sm text-slate-500 mt-1">These are the nameservers currently stored for this domain.</p>
                                </div>
                                <a href="{{ route('client.domains.dns', $domain) }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-500 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z" /></svg>
                                    Edit
                                </a>
                            </div>
                            <div class="p-5">
                                @if(is_array($domain->nameservers) && count($domain->nameservers) > 0)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach($domain->nameservers as $ns)
                                            <div class="font-mono text-sm text-slate-800 bg-slate-50 border border-slate-200 rounded-md px-3 py-2 truncate">{{ $ns }}</div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-sm text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-lg p-5 text-center">No nameservers assigned yet.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded-lg border border-slate-200 bg-white p-5">
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">Protection</h3>
                            <div class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm text-slate-600">Registrar Lock</span>
                                    <span class="text-sm font-bold {{ $domain->registrar_lock ? 'text-emerald-700' : 'text-slate-500' }}">{{ $domain->registrar_lock ? 'Enabled' : 'Disabled' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm text-slate-600">Privacy Protection</span>
                                    <span class="text-sm font-bold {{ $domain->privacy_protection ? 'text-emerald-700' : 'text-slate-500' }}">{{ $domain->privacy_protection ? 'Enabled' : 'Disabled' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm text-slate-600">Premium DNS</span>
                                    <span class="text-sm font-bold {{ $domain->premium_dns ? 'text-emerald-700' : 'text-slate-500' }}">{{ $domain->premium_dns ? 'Enabled' : 'Disabled' }}</span>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('client.domains.dns', $domain) }}" class="block rounded-lg border border-indigo-200 bg-indigo-50 p-5 hover:bg-indigo-100 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-bold text-indigo-900">Manage Nameservers</div>
                                    <div class="text-sm text-indigo-700 mt-1">Update DNS delegation at the registrar.</div>
                                </div>
                                <svg class="w-5 h-5 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
