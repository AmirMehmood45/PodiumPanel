<x-app-layout>
    <x-slot name="header">
        Manage Service: {{ $service->domain ?? $service->product->name }}
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        @if(session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
            {{ session('error') }}
        </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: Service Overview & Quick Actions -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Main Status Card -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-8">
                        @if($service->status === 'active')
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2"></span> Active
                            </span>
                        @elseif($service->status === 'pending')
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                <span class="w-2 h-2 bg-amber-500 rounded-full mr-2"></span> Pending Setup
                            </span>
                        @else
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                {{ ucfirst($service->status) }}
                            </span>
                        @endif
                    </div>

                    <h2 class="text-2xl font-black text-slate-900 mb-2">{{ $service->product->name }}</h2>
                    <p class="text-indigo-600 font-bold mb-8 text-lg">{{ $service->domain }}</p>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 border-t border-slate-100 pt-8">
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Billing Cycle</div>
                            <div class="font-bold text-slate-900">{{ ucfirst($service->billing_cycle) }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Recurring Amount</div>
                            <div class="font-bold text-slate-900">{{ \App\Helpers\CurrencyHelper::format($service->recurring_amount) }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Next Due Date</div>
                            <div class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($service->next_due_date)->format('M j, Y') }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Server</div>
                            <div class="font-bold text-slate-900">{{ optional($service->server)->name ?? 'Unassigned' }}</div>
                        </div>
                    </div>
                </div>

                @if($service->status === 'active' && $availableUpgradeProducts->isNotEmpty())
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-6">
                        <div>
                            <h3 class="text-lg font-black text-slate-900">Change Package</h3>
                            <p class="text-sm text-slate-500 mt-1">Switch this service to another compatible hosting package. Upgrades create a prorated invoice before the package is changed.</p>
                        </div>

                        @if($pendingServiceChange)
                            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-bold">
                                {{ ucfirst(str_replace('_', ' ', $pendingServiceChange->status)) }}
                                @if($pendingServiceChange->invoice && $pendingServiceChange->invoice->status !== 'paid')
                                    <a href="{{ route('client.invoices.show', $pendingServiceChange->invoice) }}" class="ml-2 text-amber-900 underline">View invoice</a>
                                @endif
                            </div>
                        @else
                            <form method="POST" action="{{ route('client.services.package-change', $service->id) }}" class="w-full md:w-auto min-w-0 md:min-w-[22rem]">
                                @csrf
                                <div class="flex flex-col sm:flex-row gap-3">
                                    <label for="package-change-product" class="sr-only">Select package</label>
                                    <select id="package-change-product" name="product_id" required class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                                        <option value="">Select package</option>
                                        @foreach($availableUpgradeProducts as $product)
                                            @php
                                                $price = optional($product->pricings->first())->{$service->billing_cycle};
                                            @endphp
                                            <option value="{{ $product->id }}">{{ $product->name }} - {{ \App\Helpers\CurrencyHelper::format($price) }}/{{ str_replace('_', ' ', $service->billing_cycle) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm text-sm whitespace-nowrap">Request Change</button>
                                </div>
                                @error('product_id')
                                    <p class="text-sm text-rose-600 mt-2">{{ $message }}</p>
                                @enderror
                            </form>
                        @endif
                    </div>
                </div>
                @endif

                @if($service->status === 'active' && $service->product->type === 'hosting')
                <!-- Quick Shortcuts -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <a href="{{ route('client.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-indigo-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">Email Accounts</span>
                    </a>
                    
                    <a href="{{ route('client.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-emerald-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">MySQL Databases</span>
                    </a>

                    <a href="{{ $linkedDomain ? route('client.domains.dns', $linkedDomain) : route('client.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" @if(!$linkedDomain) target="_blank" @endif class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-amber-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">DNS Management</span>
                    </a>

                    <a href="{{ route('client.services.cphulk', $service->id) }}" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-rose-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-rose-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">IP Security</span>
                    </a>
                </div>
                @endif

                <!-- Uptime Monitors Section -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 mt-8">
                    <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-6">
                        <div>
                            <h2 class="text-xl font-black text-slate-900">Uptime Monitoring</h2>
                            <p class="text-sm text-slate-500 mt-1">Get instant WhatsApp alerts if your website goes down.</p>
                        </div>
                        <form action="{{ route('client.services.uptime.store', $service->id) }}" method="POST" class="flex w-full md:w-auto gap-2">
                            @csrf
                            <label for="uptime-url" class="sr-only">Monitor URL</label>
                            <input id="uptime-url" type="url" name="url" placeholder="https://yourdomain.com" required class="flex-1 md:w-64 rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                            <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold py-2.5 px-5 rounded-xl text-sm shadow-md transition-all flex-shrink-0">Add</button>
                        </form>
                    </div>
                    
                    @if(isset($monitors) && $monitors->count() > 0)
                        <div class="grid grid-cols-1 gap-4">
                            @foreach($monitors as $monitor)
                            <div class="flex items-center justify-between p-4 rounded-xl border border-slate-100 bg-slate-50 hover:bg-slate-100/50 transition-colors">
                                <div class="flex items-center gap-4">
                                    <div class="flex-shrink-0">
                                        @if($monitor->status === 'up')
                                            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 shadow-sm">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            </div>
                                        @elseif($monitor->status === 'down')
                                            <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600 shadow-sm">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </div>
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 shadow-sm">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $monitor->url }}</div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            Last checked: <span class="font-medium text-slate-700">{{ $monitor->last_checked_at ? $monitor->last_checked_at->diffForHumans() : 'Never' }}</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-3">
                                    @if($monitor->status === 'up')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-emerald-100 text-emerald-800 tracking-wide">UP</span>
                                    @elseif($monitor->status === 'down')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-rose-100 text-rose-800 tracking-wide">DOWN</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-slate-200 text-slate-800 tracking-wide">{{ strtoupper($monitor->status) }}</span>
                                    @endif
                                    
                                    <form action="{{ route('client.services.uptime.destroy', [$service->id, $monitor->id]) }}" method="POST" data-confirm="Delete this monitor?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Delete Monitor" aria-label="Delete monitor {{ $monitor->url }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-10 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
                            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm text-indigo-500">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <h3 class="font-bold text-slate-900 mb-1">No Monitors Yet</h3>
                            <p class="text-sm text-slate-500">Add a URL above to start monitoring your website uptime.</p>
                        </div>
                    @endif
                </div>

                <!-- Cancellation Request / Danger Zone -->
                <div class="bg-white border border-rose-100 rounded-2xl shadow-sm overflow-hidden mt-8">
                    <div class="border-b border-rose-100 bg-rose-50/50 p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600 flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-black text-rose-900">Danger Zone</h3>
                                <p class="text-sm text-rose-700 mt-0.5">Proceed with caution. These actions may be irreversible.</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 md:p-8">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                            <div>
                                <h4 class="font-bold text-slate-900 text-lg">Cancel Service</h4>
                                <p class="text-sm text-slate-500 mt-1 max-w-lg">Submit a request to permanently cancel this service and delete all associated data. You can choose to cancel immediately or at the end of your current billing period.</p>
                            </div>
                            
                            @if($service->cancellation()->exists())
                                <div class="bg-amber-50 border border-amber-200 text-amber-800 px-5 py-3 rounded-xl text-sm font-bold shadow-sm whitespace-nowrap">
                                    <span class="w-2 h-2 bg-amber-500 rounded-full inline-block mr-2 animate-pulse"></span>
                                    Cancellation Pending
                                </div>
                            @else
                                <button type="button" data-toggle-target="#cancellation-form-wrapper" class="bg-white border-2 border-rose-200 hover:border-rose-600 text-rose-600 hover:bg-rose-50 font-bold py-2.5 px-6 rounded-xl transition-all whitespace-nowrap shadow-sm">
                                    Request Cancellation
                                </button>
                            @endif
                        </div>

                        @if(!$service->cancellation()->exists())
                        <div id="cancellation-form-wrapper" class="hidden mt-8 pt-8 border-t border-slate-100">
                            <form action="{{ route('client.services.cancel', $service->id) }}" method="POST" class="bg-slate-50 border border-slate-200 rounded-xl p-6 relative" data-confirm="Are you absolutely sure you want to submit this cancellation request?">
                                <button type="button" data-toggle-target="#cancellation-form-wrapper" aria-label="Close cancellation form" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                                
                                <h5 class="font-black text-slate-800 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    Cancellation Details
                                </h5>
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">When should we cancel?</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <label class="relative flex items-center justify-center p-4 border border-slate-200 rounded-xl cursor-pointer hover:bg-white bg-white shadow-sm has-[:checked]:border-indigo-600 has-[:checked]:ring-1 has-[:checked]:ring-indigo-600 transition-all">
                                                <input type="radio" name="cancellation_type" value="end_of_billing_period" class="sr-only" required checked>
                                                <div class="text-center">
                                                    <span class="block font-bold text-slate-900 mb-1">End of Billing Period</span>
                                                    <span class="block text-xs text-slate-500">Keep it active until it expires</span>
                                                </div>
                                            </label>
                                            <label class="relative flex items-center justify-center p-4 border border-slate-200 rounded-xl cursor-pointer hover:bg-white bg-white shadow-sm has-[:checked]:border-rose-600 has-[:checked]:ring-1 has-[:checked]:ring-rose-600 transition-all">
                                                <input type="radio" name="cancellation_type" value="immediate" class="sr-only" required>
                                                <div class="text-center">
                                                    <span class="block font-bold text-slate-900 mb-1">Immediate</span>
                                                    <span class="block text-xs text-rose-500">Delete data right now</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label for="cancellation-reason" class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Reason for Cancellation</label>
                                        <textarea id="cancellation-reason" name="cancellation_reason" rows="3" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm transition-all" required placeholder="Please briefly tell us why you are leaving so we can improve our services..."></textarea>
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="bg-rose-600 hover:bg-rose-500 text-white font-bold py-2.5 px-6 rounded-xl shadow-md transition-all text-sm flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6"></path></svg>
                                        Confirm Cancellation Request
                                    </button>
                                </div>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Right Column: Hosting Credentials & cPanel SSO -->
            <div class="space-y-6">
                @if($service->status === 'active' && $service->product->type === 'hosting')
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 text-center">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Control Panel</h3>
                    <p class="text-sm text-slate-500 mb-6">Access your web hosting control panel securely without needing your password.</p>
                    <a href="{{ route('client.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="block w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:shadow-lg transition-all text-sm mb-3">
                        Login to cPanel
                    </a>
                    <a href="{{ route('client.services.sso', ['id' => $service->id, 'app' => 'webmaild']) }}" target="_blank" class="block w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-4 rounded-xl transition-all text-sm">
                        Login to Webmail
                    </a>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-6">Hosting Credentials</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Server IP</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                <code class="text-sm font-bold text-slate-700">{{ optional($service->server)->ip_address }}</code>
                                <button type="button" class="text-slate-400 hover:text-indigo-600" aria-label="Copy server IP"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg></button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Username</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                <code class="text-sm font-bold text-slate-700">{{ $service->username }}</code>
                                <button type="button" class="text-slate-400 hover:text-indigo-600" aria-label="Copy hosting username"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg></button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Password</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                <code class="text-sm font-bold text-slate-700">••••••••••••</code>
                                <button type="button" class="text-slate-400 hover:text-indigo-600" aria-label="Show hosting password"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg></button>
                            </div>
                    </div>
                </div>

                <!-- cPHulk IP Whitelisting -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 mt-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Unblock IP (cPHulk)</h3>
                    
                    @if(isset($isIpBlacklisted) && $isIpBlacklisted)
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-sm mb-4">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-rose-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <div>
                                <h4 class="font-bold">Your IP is currently blacklisted!</h4>
                                <p class="mt-1 text-rose-700">We detected that your current IP address ({{ request()->ip() }}) is blocked by the server firewall. Please whitelist it below to regain access to your site and cPanel.</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    <form action="{{ route('client.services.whitelist-ip', $service->id) }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="whitelist-ip-address" class="block text-xs font-bold text-slate-700 mb-1">IP Address to Whitelist</label>
                                <input id="whitelist-ip-address" type="text" name="ip_address" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ request()->ip() }}" value="{{ request()->ip() }}" required>
                                <p class="text-xs text-slate-500 mt-1">If you are unable to access your site/cPanel, your IP may be blocked. Enter your IP to unblock it.</p>
                            </div>
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2 px-4 rounded-xl shadow-md transition-all text-sm">
                                Whitelist IP
                            </button>
                        </div>
                    </form>
                </div>
                @endif


            </div>

        </div>
    </div>
</x-app-layout>
