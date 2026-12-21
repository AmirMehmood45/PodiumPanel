<x-app-layout>
    <x-slot name="header">
        My Domains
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
            <div class="px-5 sm:px-6 py-4 border-b border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Registered Domains</h2>
                    <p class="text-sm text-slate-500 mt-1">Manage renewals, status, and nameservers for domains on your account.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2">
                    <a href="{{ route('client.domains.transfer.create') }}" class="inline-flex items-center justify-center gap-2 bg-white hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-md text-sm font-semibold shadow-sm border border-slate-200 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                        Transfer
                    </a>
                    <a href="{{ route('client.domains.search') }}" class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2.5 rounded-md text-sm font-semibold shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Register Domain
                    </a>
                </div>
            </div>

            @if($domains->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto w-12 h-12 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-900">No domains found</h3>
                    <p class="mt-1 text-sm text-slate-500">Register a domain to manage nameservers and renewals here.</p>
                    <div class="mt-6">
                        <a href="{{ route('client.domains.search') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            Search Domains
                        </a>
                    </div>
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Domain</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Registered</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Next Due</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Auto Renew</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase tracking-wide">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-100">
                            @foreach($domains as $domain)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="{{ route('client.domains.show', $domain) }}" class="text-sm font-bold text-slate-900 hover:text-indigo-600">{{ $domain->domain_name }}</a>
                                        <div class="text-xs text-slate-500 mt-1">{{ $domain->registrar ? ucfirst($domain->registrar) : 'Registrar pending' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                        {{ $domain->registration_date ? $domain->registration_date->format('M j, Y') : 'Pending' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                        {{ $domain->expiry_date ? $domain->expiry_date->format('M j, Y') : '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($domain->status === 'active')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                                        @elseif($domain->status === 'pending' || $domain->status === 'pending_transfer')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">{{ ucfirst($domain->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm font-semibold {{ $domain->auto_renew ? 'text-emerald-700' : 'text-slate-500' }}">{{ $domain->auto_renew ? 'Enabled' : 'Disabled' }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('client.domains.show', $domain) }}" class="inline-flex items-center text-sm font-bold text-indigo-600 hover:text-indigo-700">
                                            Manage
                                            <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-slate-100">
                    @foreach($domains as $domain)
                        <a href="{{ route('client.domains.show', $domain) }}" class="block px-5 py-5 hover:bg-slate-50 transition-colors">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate">{{ $domain->domain_name }}</div>
                                    <div class="text-xs text-slate-500 mt-1">Next due: {{ $domain->expiry_date ? $domain->expiry_date->format('M j, Y') : '-' }}</div>
                                </div>
                                @if($domain->status === 'active')
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                                @elseif($domain->status === 'pending' || $domain->status === 'pending_transfer')
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">{{ ucfirst($domain->status) }}</span>
                                @endif
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Registered</div>
                                    <div class="font-semibold text-slate-700 mt-1">{{ $domain->registration_date ? $domain->registration_date->format('M j, Y') : 'Pending' }}</div>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wide">Auto Renew</div>
                                    <div class="font-semibold mt-1 {{ $domain->auto_renew ? 'text-emerald-700' : 'text-slate-500' }}">{{ $domain->auto_renew ? 'Enabled' : 'Disabled' }}</div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
