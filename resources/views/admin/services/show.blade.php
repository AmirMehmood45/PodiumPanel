<x-app-layout>
    <x-slot name="header">
        Manage Client Service: {{ $service->domain ?? $service->product->name }}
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
            <!-- Left Column: Service Details -->
            <div class="lg:col-span-2 space-y-8">
                
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-8">
                        @if($service->status === 'active')
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2"></span> Active
                            </span>
                        @elseif($service->status === 'pending')
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-700 border border-amber-200">
                                <span class="w-2 h-2 bg-amber-500 rounded-full mr-2"></span> Pending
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
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Client</div>
                            <div class="font-bold text-slate-900"><a href="{{ route('admin.clients.show', $service->user->id) }}" class="text-indigo-600 hover:text-indigo-800">{{ $service->user->name }}</a></div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Billing Cycle</div>
                            <div class="font-bold text-slate-900">{{ ucfirst($service->billing_cycle) }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Amount</div>
                            <div class="font-bold text-slate-900">{{ \App\Helpers\CurrencyHelper::format($service->recurring_amount) }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Next Due Date</div>
                            <div class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($service->next_due_date)->format('M j, Y') }}</div>
                        </div>
                    </div>
                </div>

                @if($service->status === 'active' && $service->product->type === 'hosting')
                <!-- Quick Shortcuts -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
                    <a href="{{ route('admin.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-indigo-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">Email Accounts</span>
                    </a>
                    
                    <a href="{{ route('admin.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-emerald-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">MySQL Databases</span>
                    </a>

                    <a href="{{ $linkedDomain ? route('admin.domains.show', $linkedDomain) : route('admin.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" @if(!$linkedDomain) target="_blank" @endif class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-amber-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">DNS Management</span>
                    </a>

                    <a href="{{ route('admin.clients.cphulk', $service->user->id) }}" class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 text-center hover:border-rose-300 hover:shadow-md transition-all group">
                        <div class="w-11 h-11 mx-auto bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center mb-3 group-hover:bg-rose-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <span class="font-bold text-slate-700 text-sm">IP Security</span>
                    </a>
                </div>
                @endif

                <!-- Admin Service Actions -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 mt-8">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Module Commands</h3>
                    <div class="flex flex-wrap gap-4">
                        <form method="POST" action="{{ route('admin.services.provision', $service->id) }}">
                            @csrf
                            <button type="submit" @disabled($service->status !== 'pending') class="bg-indigo-600 hover:bg-indigo-500 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold py-2 px-4 rounded-lg shadow-sm text-sm">Create Account</button>
                        </form>
                        <form method="POST" action="{{ route('admin.services.suspend', $service->id) }}">
                            @csrf
                            <button type="submit" @disabled($service->status !== 'active') class="bg-amber-600 hover:bg-amber-500 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold py-2 px-4 rounded-lg shadow-sm text-sm">Suspend Account</button>
                        </form>
                        <form method="POST" action="{{ route('admin.services.unsuspend', $service->id) }}">
                            @csrf
                            <button type="submit" @disabled($service->status !== 'suspended') class="bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold py-2 px-4 rounded-lg shadow-sm text-sm">Unsuspend Account</button>
                        </form>
                        <form method="POST" action="{{ route('admin.services.terminate', $service->id) }}" data-confirm="Terminate this hosting account?">
                            @csrf
                            <button type="submit" @disabled(! in_array($service->status, ['active', 'suspended'], true)) class="bg-rose-600 hover:bg-rose-500 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold py-2 px-4 rounded-lg shadow-sm text-sm">Terminate Account</button>
                        </form>
                    </div>
                </div>

                @php
                    $attentionActions = $service->moduleActions
                        ->whereIn('status', ['failed', 'processing'])
                        ->sortByDesc('updated_at');
                @endphp

                @if($attentionActions->isNotEmpty())
                <div class="bg-amber-50 border border-amber-200 rounded-2xl shadow-sm p-8 mt-8">
                    <h3 class="text-lg font-bold text-amber-950 mb-4">Module Actions Need Attention</h3>
                    <div class="overflow-hidden rounded-xl border border-amber-200 bg-white">
                        <table class="min-w-full divide-y divide-amber-100">
                            <thead class="bg-amber-100/70">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase tracking-wider">Action</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase tracking-wider">Source</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-amber-900 uppercase tracking-wider">Last Error</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-amber-900 uppercase tracking-wider">Retry</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-100">
                                @foreach($attentionActions as $moduleAction)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-bold text-slate-900">{{ ucfirst($moduleAction->action) }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ ucfirst($moduleAction->status) }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ ucfirst($moduleAction->source) }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $moduleAction->last_error }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.module-actions.retry', $moduleAction) }}">
                                            @csrf
                                            <button type="submit" class="bg-amber-600 hover:bg-amber-500 text-white font-bold py-2 px-4 rounded-lg shadow-sm text-sm">Retry</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <!-- Uptime Monitors Section -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 mt-8">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-black text-slate-900">Uptime Monitoring</h2>
                    </div>
                    
                    @if(isset($service->uptimeMonitors) && $service->uptimeMonitors->count() > 0)
                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">URL</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Last Checked</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    @foreach($service->uptimeMonitors as $monitor)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                                            {{ $monitor->url }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($monitor->status === 'up')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">UP</span>
                                            @elseif($monitor->status === 'down')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">DOWN</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800">{{ strtoupper($monitor->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                            {{ $monitor->last_checked_at ? \Carbon\Carbon::parse($monitor->last_checked_at)->diffForHumans() : 'Never' }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8 text-slate-500">
                            No uptime monitors configured by the client.
                        </div>
                    @endif
                </div>

            </div>

            <!-- Right Column: Hosting Credentials & cPanel SSO -->
            <div class="space-y-6">
                @if($service->product->type === 'hosting')
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 text-center">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Admin Control Panel Access</h3>
                    <p class="text-sm text-slate-500 mb-6">Access the client's cPanel directly as root via WHM Single Sign-On.</p>
                    <a href="{{ route('admin.services.sso', ['id' => $service->id, 'app' => 'cpaneld']) }}" target="_blank" class="block w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:shadow-lg transition-all text-sm mb-3">
                        Login to cPanel
                    </a>
                    <a href="{{ route('admin.services.sso', ['id' => $service->id, 'app' => 'webmaild']) }}" target="_blank" class="block w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-4 rounded-xl transition-all text-sm">
                        Login to Webmail
                    </a>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-6">Hosting Credentials</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Server</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                @if($service->server)
                                    <code class="text-sm font-bold text-slate-700"><a href="{{ route('admin.servers.edit', $service->server) }}" class="text-indigo-600 hover:underline">{{ $service->server->name }}</a></code>
                                @else
                                    <code class="text-sm font-bold text-slate-700">Unassigned</code>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Username</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                <code class="text-sm font-bold text-slate-700">{{ $service->username }}</code>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Password</label>
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg p-3">
                                <code class="text-sm font-bold text-slate-700">{{ $service->password }}</code>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
