<x-app-layout>
    <x-slot name="header">
        <span class="flex items-center gap-3 min-w-0">
            <a href="{{ route('admin.domains.index') }}" class="shrink-0 text-slate-400 hover:text-indigo-600 transition-colors" aria-label="Back to domains">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            </a>
            <span class="min-w-0 truncate">
                {{ __('Manage Domain: ') }} <span class="text-indigo-600">{{ $domain->domain_name }}</span>
            </span>
            <span class="hidden sm:inline-flex shrink-0 px-3 py-1 text-xs leading-5 font-bold rounded-full
                @if($domain->status === 'active') bg-emerald-100 text-emerald-800 border border-emerald-200
                @elseif($domain->status === 'pending' || $domain->status === 'pending_transfer') bg-amber-100 text-amber-800 border border-amber-200
                @elseif($domain->status === 'expired') bg-rose-100 text-rose-800 border border-rose-200
                @else bg-slate-100 text-slate-800 border border-slate-200 @endif">
                {{ ucfirst($domain->status) }}
            </span>
        </span>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-alert type="success" />
            <x-alert type="error" />

            <!-- Registrar Commands Toolbar -->
            <div class="bg-slate-800 p-4 rounded-xl shadow-lg flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-3">
                    <form action="{{ route('admin.domains.sync', $domain) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white text-sm font-medium rounded-lg transition-colors border border-slate-600">
                            <svg class="w-4 h-4 mr-2 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Sync with Registrar
                        </button>
                    </form>
                    <form action="{{ route('admin.domains.renew', $domain) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-medium rounded-lg transition-colors shadow-sm">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Renew Domain
                        </button>
                    </form>
                    <form action="{{ route('admin.domains.epp', $domain) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white text-sm font-medium rounded-lg transition-colors border border-slate-600">
                            <svg class="w-4 h-4 mr-2 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                            Get EPP Code
                        </button>
                    </form>
                </div>
                <div class="text-slate-400 text-sm flex items-center">
                    <span class="mr-2">Registrar:</span>
                    <span class="px-2 py-1 bg-slate-900 rounded text-slate-300 font-mono text-xs uppercase">{{ $domain->registrar ?? 'None' }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column: Core Settings -->
                <div class="lg:col-span-2">

                    <!-- Tab Navigation -->
                    <div class="border-b border-slate-200 mb-6 overflow-x-auto">
                        <nav class="-mb-px flex space-x-6 min-w-max" aria-label="Tabs" id="domain-tabs">
                            <button type="button" data-domain-tab="settings" class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors flex items-center border-indigo-500 text-indigo-600">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Settings
                            </button>
                            <button type="button" data-domain-tab="nameservers" class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors flex items-center border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                                Nameservers
                            </button>
                            <button type="button" data-domain-tab="dns" class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors flex items-center border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                                DNS
                            </button>
                            <button type="button" data-domain-tab="whois" class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors flex items-center border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                WHOIS
                            </button>
                            <button type="button" data-domain-tab="email" class="whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors flex items-center border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                Email
                            </button>
                        </nav>
                    </div>

                    <!-- Domain Details Form -->
                    <div id="tab-settings" class="tab-content bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Domain Settings
                        </h3>
                        <form action="{{ route('admin.domains.update', $domain) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Domain Name</label>
                                    <input type="text" value="{{ $domain->domain_name }}" class="mt-1 block w-full rounded-lg border-slate-300 bg-slate-50 text-slate-500 shadow-sm sm:text-sm" disabled>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Client</label>
                                    <select class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option>{{ $domain->user->name ?? 'Unassigned' }} ({{ $domain->user->email ?? '' }})</option>
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500"><a href="{{ route('admin.clients.show', $domain->user_id) }}" class="text-indigo-600 hover:underline">View Client Profile</a></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Registration Date</label>
                                    <input type="date" value="{{ $domain->registration_date ? $domain->registration_date->format('Y-m-d') : '' }}" class="mt-1 block w-full rounded-lg border-slate-300 bg-slate-50 shadow-sm sm:text-sm" disabled>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Expiry Date</label>
                                    <input type="date" name="expiry_date" value="{{ $domain->expiry_date ? $domain->expiry_date->format('Y-m-d') : '' }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Recurring Amount</label>
                                    <div class="mt-1 relative rounded-lg shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-slate-500 sm:text-sm">$</span>
                                        </div>
                                        <input type="text" name="recurring_amount" value="{{ $domain->recurring_amount }}" class="pl-7 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Status</label>
                                    <select name="status" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="pending" {{ $domain->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="pending_transfer" {{ $domain->status == 'pending_transfer' ? 'selected' : '' }}>Pending Transfer</option>
                                        <option value="active" {{ $domain->status == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="expired" {{ $domain->status == 'expired' ? 'selected' : '' }}>Expired</option>
                                        <option value="transfer_failed" {{ $domain->status == 'transfer_failed' ? 'selected' : '' }}>Transfer Failed</option>
                                        <option value="cancelled" {{ $domain->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>
                                @if($domain->status === 'pending_transfer' || filled($domain->transfer_status))
                                <div class="md:col-span-2 rounded-lg border border-amber-200 bg-amber-50 p-4">
                                    <div class="text-xs font-bold text-amber-700 uppercase tracking-wide">Transfer Lifecycle</div>
                                    <div class="mt-2 text-base font-black text-amber-900">{{ ucfirst(str_replace('_', ' ', $domain->transfer_status ?? 'pending')) }}</div>
                                    <div class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 text-sm text-amber-800">
                                        <div>Order: {{ $domain->transfer_order_id ?: '-' }}</div>
                                        <div>Requested: {{ $domain->transfer_requested_at ? $domain->transfer_requested_at->format('M j, Y H:i') : '-' }}</div>
                                        <div>Checked: {{ $domain->transfer_last_checked_at ? $domain->transfer_last_checked_at->format('M j, Y H:i') : '-' }}</div>
                                        <div>Completed: {{ $domain->transfer_completed_at ? $domain->transfer_completed_at->format('M j, Y') : '-' }}</div>
                                    </div>
                                    @if($domain->transfer_failure_reason)
                                        <p class="mt-3 text-sm font-semibold text-rose-700">{{ $domain->transfer_failure_reason }}</p>
                                    @endif
                                </div>
                                @endif
                                <div class="md:col-span-2">
                                    <div class="flex items-start mt-2">
                                        <div class="flex items-center h-5">
                                            <input type="checkbox" name="auto_renew" value="1" {{ $domain->auto_renew ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-slate-300 rounded">
                                        </div>
                                        <div class="ml-3 text-sm">
                                            <label class="font-medium text-slate-700">Auto Renew Enabled</label>
                                            <p class="text-slate-500">Automatically generate a renewal invoice 14 days prior to expiry.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-6 pt-5 border-t border-slate-200 flex justify-end">
                                <button type="submit" class="inline-flex justify-center py-2 px-6 border border-transparent shadow-sm text-sm font-bold rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Nameservers Form -->
                    <div id="tab-nameservers" class="tab-content hidden bg-white p-6 rounded-xl shadow-sm border border-slate-200 mb-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                            Manage Nameservers
                        </h3>
                        <form action="{{ route('admin.domains.nameservers.update', $domain) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nameserver 1</label>
                                    <input type="text" name="ns1" value="{{ old('ns1', $nameservers[0] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nameserver 2</label>
                                    <input type="text" name="ns2" value="{{ old('ns2', $nameservers[1] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nameserver 3</label>
                                    <input type="text" name="ns3" value="{{ old('ns3', $nameservers[2] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nameserver 4</label>
                                    <input type="text" name="ns4" value="{{ old('ns4', $nameservers[3] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono">
                                </div>
                            </div>
                            <div class="mt-6 pt-5 border-t border-slate-200 flex justify-end">
                                <button type="submit" class="inline-flex justify-center py-2 px-6 border border-slate-300 shadow-sm text-sm font-bold rounded-lg text-slate-700 bg-white hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Update at Registrar
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Advanced DNS Zone Editor -->
                    <div id="tab-dns" class="tab-content hidden bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                            Advanced DNS Zone Editor
                        </h3>
                        <p class="text-sm text-slate-500 mb-4">Manage host records like A, CNAME, TXT, and MX. Only works if the domain is using the registrar's default nameservers.</p>

                        <form action="{{ route('admin.domains.dns.records.update', $domain) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="overflow-x-auto mb-4 border border-slate-200 rounded-lg">
                                <table class="min-w-full divide-y divide-slate-200">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-bold text-slate-500 uppercase">Host / Name</th>
                                            <th class="px-4 py-2 text-left text-xs font-bold text-slate-500 uppercase">Record Type</th>
                                            <th class="px-4 py-2 text-left text-xs font-bold text-slate-500 uppercase">Address / Value</th>
                                            <th class="px-4 py-2 text-left text-xs font-bold text-slate-500 uppercase">MX Pref</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dns-records-body" class="bg-white divide-y divide-slate-200">
                                        @forelse($dnsRecords as $record)
                                        <tr>
                                            <td class="px-4 py-2"><input type="text" name="dns_record_name[]" value="{{ $record['Name'] }}" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" required></td>
                                            <td class="px-4 py-2">
                                                <select name="dns_record_type[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-bold">
                                                    <option value="A" {{ $record['Type'] == 'A' ? 'selected' : '' }}>A (Address)</option>
                                                    <option value="AAAA" {{ $record['Type'] == 'AAAA' ? 'selected' : '' }}>AAAA (IPv6)</option>
                                                    <option value="CNAME" {{ $record['Type'] == 'CNAME' ? 'selected' : '' }}>CNAME (Alias)</option>
                                                    <option value="MX" {{ $record['Type'] == 'MX' ? 'selected' : '' }}>MX (Mail)</option>
                                                    <option value="TXT" {{ $record['Type'] == 'TXT' ? 'selected' : '' }}>TXT (Text/SPF)</option>
                                                    <option value="SRV" {{ $record['Type'] == 'SRV' ? 'selected' : '' }}>SRV</option>
                                                </select>
                                            </td>
                                            <td class="px-4 py-2"><input type="text" name="dns_record_address[]" value="{{ $record['Address'] }}" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" required></td>
                                            <td class="px-4 py-2"><input type="number" name="dns_record_mxpref[]" value="{{ $record['MXPref'] ?? '10' }}" class="block w-full border-slate-300 rounded-md sm:text-sm"></td>
                                        </tr>
                                        @empty
                                        <!-- Default empty rows -->
                                        @for($i=0; $i<3; $i++)
                                        <tr>
                                            <td class="px-4 py-2"><input type="text" name="dns_record_name[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" placeholder="@ or www"></td>
                                            <td class="px-4 py-2">
                                                <select name="dns_record_type[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-bold">
                                                    <option value="A">A (Address)</option>
                                                    <option value="CNAME">CNAME (Alias)</option>
                                                    <option value="MX">MX (Mail)</option>
                                                    <option value="TXT">TXT (Text/SPF)</option>
                                                </select>
                                            </td>
                                            <td class="px-4 py-2"><input type="text" name="dns_record_address[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" placeholder="IP or Target"></td>
                                            <td class="px-4 py-2"><input type="number" name="dns_record_mxpref[]" class="block w-full border-slate-300 rounded-md sm:text-sm" placeholder="10"></td>
                                        </tr>
                                        @endfor
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex justify-between items-center mt-4">
                                <button type="button" data-add-dns-row class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                                    Add Another Record
                                </button>
                                <button type="submit" class="inline-flex justify-center py-2 px-6 border border-slate-300 shadow-sm text-sm font-bold rounded-lg text-slate-700 bg-white hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Save DNS Zone
                                </button>
                            </div>
                        </form>

                    </div>

                    <!-- WHOIS Contacts Management -->
                    <div id="tab-whois" class="tab-content hidden bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                            WHOIS Contact Information
                        </h3>

                        @if($domain->privacy_protection)
                            <div class="mb-6 p-4 rounded-lg bg-emerald-50 border border-emerald-100 flex">
                                <svg class="w-5 h-5 text-emerald-500 mr-3 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                <div>
                                    <h4 class="text-sm font-bold text-emerald-800">WHOIS Privacy is Enabled</h4>
                                    <p class="text-xs text-emerald-600 mt-1">Your personal details below are hidden from the public WHOIS database. Only the registrar and registry can see this information.</p>
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('admin.domains.contacts.update', $domain) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="space-y-6">
                                @php $contactTypes = ['Registrant', 'Admin', 'Tech']; @endphp
                                @foreach($contactTypes as $type)
                                @php $c = $contacts[$type] ?? []; @endphp
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <div class="bg-slate-50 px-4 py-3 border-b border-slate-200">
                                        <h4 class="font-bold text-slate-700">{{ $type }} Contact</h4>
                                    </div>
                                    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">First Name</label>
                                            <input type="text" name="contacts[{{ $type }}][FirstName]" value="{{ $c['FirstName'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">Last Name</label>
                                            <input type="text" name="contacts[{{ $type }}][LastName]" value="{{ $c['LastName'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-500">Address</label>
                                            <input type="text" name="contacts[{{ $type }}][Address1]" value="{{ $c['Address1'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">City</label>
                                            <input type="text" name="contacts[{{ $type }}][City]" value="{{ $c['City'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">State/Province</label>
                                            <input type="text" name="contacts[{{ $type }}][StateProvince]" value="{{ $c['StateProvince'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">Postal Code</label>
                                            <input type="text" name="contacts[{{ $type }}][PostalCode]" value="{{ $c['PostalCode'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">Country Code (e.g. US)</label>
                                            <input type="text" name="contacts[{{ $type }}][Country]" value="{{ $c['Country'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">Phone (e.g. +1.5555555)</label>
                                            <input type="text" name="contacts[{{ $type }}][Phone]" value="{{ $c['Phone'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500">Email Address</label>
                                            <input type="email" name="contacts[{{ $type }}][EmailAddress]" value="{{ $c['EmailAddress'] ?? '' }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            <div class="mt-6 flex justify-end">
                                <button type="submit" class="inline-flex justify-center py-2 px-6 border border-transparent shadow-sm text-sm font-bold rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Save WHOIS Contacts
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Email Forwarding -->
                    <div id="tab-email" class="tab-content hidden bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            Email Forwarding
                        </h3>

                        <form action="{{ route('admin.domains.email-forwarding.update', $domain) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-200">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Mailbox</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Forward To</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-slate-200" id="email-forwards-body">
                                        @forelse($emailForwards as $forward)
                                        <tr>
                                            <td class="px-4 py-2">
                                                <div class="flex items-center">
                                                    <input type="text" name="mailbox[]" value="{{ $forward['MailBox'] }}" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono text-right" placeholder="hello">
                                                    <span class="ml-2 text-slate-500 font-mono">{{ '@'.$domain->domain_name }}</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-2"><input type="email" name="forward_to[]" value="{{ $forward['ForwardTo'] }}" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" placeholder="your@gmail.com"></td>
                                        </tr>
                                        @empty
                                        <!-- Default empty rows -->
                                        @for($i=0; $i<2; $i++)
                                        <tr>
                                            <td class="px-4 py-2">
                                                <div class="flex items-center">
                                                    <input type="text" name="mailbox[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono text-right" placeholder="hello">
                                                    <span class="ml-2 text-slate-500 font-mono">{{ '@'.$domain->domain_name }}</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-2"><input type="email" name="forward_to[]" class="block w-full border-slate-300 rounded-md sm:text-sm font-mono" placeholder="your@gmail.com"></td>
                                        </tr>
                                        @endfor
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex justify-between items-center mt-4">
                                <button type="button" data-add-email-row data-domain-name="{{ $domain->domain_name }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                                    Add Another Mailbox
                                </button>
                                <button type="submit" class="inline-flex justify-center py-2 px-6 border border-slate-300 shadow-sm text-sm font-bold rounded-lg text-slate-700 bg-white hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Save Forwarding
                                </button>
                            </div>
                        </form>

                    </div>

                    <!-- Private Nameservers -->
                    <div id="tab-private-nameservers" class="tab-content hidden bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                            <div>
                                <h2 class="text-xl font-bold text-slate-800">Private Nameservers</h2>
                                <p class="text-sm text-slate-500 mt-1">Register custom nameservers (e.g. ns1.{{ $domain->domain_name }}) pointing to specific IPs.</p>
                            </div>
                            <button type="button" data-toggle-target="#register-ns-form" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors">
                                Register New
                            </button>
                        </div>

                        <div id="register-ns-form" class="hidden mb-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                            <h4 class="font-bold text-slate-800 mb-3 text-sm">Register Nameserver</h4>
                            <form action="{{ route('admin.domains.nameservers.register', $domain) }}" method="POST" class="flex items-end space-x-4">
                                @csrf
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Nameserver</label>
                                    <div class="flex items-center">
                                        <input type="text" name="nameserver" class="block w-full border-slate-300 rounded-md sm:text-sm text-right" placeholder="ns1" required>
                                        <span class="ml-2 text-slate-500 text-sm">.{{ $domain->domain_name }}</span>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">IP Address</label>
                                    <input type="text" name="ip" class="block w-full border-slate-300 rounded-md sm:text-sm" placeholder="192.168.1.1" required>
                                </div>
                                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-md text-sm font-bold shadow-sm hover:bg-emerald-500 transition-colors">
                                    Save
                                </button>
                            </form>
                        </div>

                        <!-- Update Nameserver IP -->
                        <div class="mb-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                            <h4 class="font-bold text-slate-800 mb-3 text-sm">Update Nameserver IP</h4>
                            <form action="{{ route('admin.domains.nameservers.registered.update', $domain) }}" method="POST" class="flex items-end space-x-4">
                                @csrf
                                @method('PUT')
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Nameserver</label>
                                    <div class="flex items-center">
                                        <input type="text" name="nameserver" class="block w-full border-slate-300 rounded-md sm:text-sm text-right" placeholder="ns1" required>
                                        <span class="ml-2 text-slate-500 text-sm">.{{ $domain->domain_name }}</span>
                                    </div>
                                </div>
                                <div class="w-1/4">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Old IP</label>
                                    <input type="text" name="old_ip" class="block w-full border-slate-300 rounded-md sm:text-sm" placeholder="Current IP" required>
                                </div>
                                <div class="w-1/4">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">New IP</label>
                                    <input type="text" name="new_ip" class="block w-full border-slate-300 rounded-md sm:text-sm" placeholder="New IP" required>
                                </div>
                                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors">
                                    Update
                                </button>
                            </form>
                        </div>

                        <!-- Delete Nameserver -->
                        <div class="bg-rose-50 p-4 rounded-lg border border-rose-200">
                            <h4 class="font-bold text-rose-800 mb-3 text-sm">Delete Nameserver</h4>
                            <form action="{{ route('admin.domains.nameservers.delete', $domain) }}" method="POST" class="flex items-end space-x-4" data-confirm="Are you sure you want to delete this nameserver?">
                                @csrf
                                @method('DELETE')
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-rose-700 mb-1">Nameserver to Delete</label>
                                    <div class="flex items-center">
                                        <input type="text" name="nameserver" class="block w-full border-rose-300 rounded-md sm:text-sm text-right bg-white" placeholder="ns1" required>
                                        <span class="ml-2 text-rose-500 text-sm">.{{ $domain->domain_name }}</span>
                                    </div>
                                </div>
                                <button type="submit" class="bg-rose-600 text-white px-4 py-2 rounded-md text-sm font-bold shadow-sm hover:bg-rose-500 transition-colors">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Info & Logs -->
                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Security & Protection</h3>

                        <form action="{{ route('admin.domains.lock.toggle', $domain) }}" method="POST" class="mb-4 flex items-center justify-between">
                            @csrf
                            @method('PUT')
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Registrar Lock</h4>
                                <p class="text-xs text-slate-500">Prevent unauthorized transfers</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="registrar_lock" class="sr-only peer" data-submit-on-change {{ $domain->registrar_lock ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                            </label>
                        </form>

                        <form action="{{ route('admin.domains.privacy.toggle', $domain) }}" method="POST" class="mb-4 flex items-center justify-between">
                            @csrf
                            @method('PUT')
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">WHOIS Privacy</h4>
                                <p class="text-xs text-slate-500">Hide public contact details</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="privacy_protection" class="sr-only peer" data-submit-on-change {{ $domain->privacy_protection ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                            </label>
                        </form>

                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Premium DNS</h4>
                                <p class="text-xs text-slate-500">Requires registrar purchase or activation confirmation</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $domain->premium_dns ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $domain->premium_dns ? 'Confirmed Active' : 'Not Active' }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-indigo-50 p-6 rounded-xl border border-indigo-100">
                        <h3 class="text-indigo-900 font-bold mb-4">Quick Stats</h3>
                        <dl class="space-y-4">
                            <div>
                                <dt class="text-sm font-medium text-indigo-700">Days Until Expiry</dt>
                                <dd class="mt-1 text-2xl font-black text-indigo-900">
                                    @if($domain->expiry_date)
                                        @if($domain->expiry_date->isPast())
                                            <span class="text-rose-600">Expired</span>
                                        @else
                                            {{ now()->diffInDays($domain->expiry_date) }} <span class="text-sm font-medium text-indigo-600">days</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                            <div class="pt-4 border-t border-indigo-200/60">
                                <dt class="text-sm font-medium text-indigo-700">Total Revenue</dt>
                                <dd class="mt-1 text-lg font-bold text-indigo-900">{{ \App\Helpers\CurrencyHelper::getSymbol() }}{{ number_format($domain->recurring_amount * max(1, now()->diffInYears($domain->registration_date)), 2) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Recent Activity</h3>
                        <div class="flow-root">
                            <ul class="-mb-8">
                                <li>
                                    <div class="relative pb-8">
                                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-slate-200" aria-hidden="true"></span>
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm text-slate-500">Domain synced successfully</p>
                                                </div>
                                                <div class="text-right text-xs whitespace-nowrap text-slate-500">
                                                    <time datetime="{{ now()->toIso8601String() }}">Just now</time>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                <li>
                                    <div class="relative pb-8">
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-indigo-100 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm text-slate-500">Domain registered</p>
                                                </div>
                                                <div class="text-right text-xs whitespace-nowrap text-slate-500">
                                                    <time datetime="{{ $domain->registration_date ? $domain->registration_date->toIso8601String() : '' }}">{{ $domain->registration_date ? $domain->registration_date->diffForHumans() : '-' }}</time>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
