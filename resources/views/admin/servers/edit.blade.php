<x-app-layout>
    <x-slot name="header">
        Edit Server: {{ $server->name }}
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.servers.update', $server) }}" method="POST" class="space-y-8">
            @csrf
            @method('PUT')
            
            @if ($errors->any())
            <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Server Details</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Server Name</label>
                        <input type="text" name="name" value="{{ old('name', $server->name) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Hostname</label>
                        <input type="text" name="hostname" value="{{ old('hostname', $server->hostname) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">IP Address</label>
                        <input type="text" name="ip_address" value="{{ old('ip_address', $server->ip_address) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Control Panel Type</label>
                        <select name="type" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="cpanel" {{ old('type', $server->type) == 'cpanel' ? 'selected' : '' }}>cPanel / WHM</option>
                            <option value="plesk" {{ old('type', $server->type) == 'plesk' ? 'selected' : '' }}>Plesk</option>
                            <option value="directadmin" {{ old('type', $server->type) == 'directadmin' ? 'selected' : '' }}>DirectAdmin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Max Accounts Limit</label>
                        <input type="number" name="max_accounts" value="{{ old('max_accounts', $server->max_accounts) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Status</label>
                        <select name="status" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="active" {{ old('status', $server->status) == 'active' ? 'selected' : '' }}>Active (Accepts new accounts)</option>
                            <option value="full" {{ old('status', $server->status) == 'full' ? 'selected' : '' }}>Full (No new accounts)</option>
                            <option value="maintenance" {{ old('status', $server->status) == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">API Connection Settings</h2>
                
                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Username</label>
                        <input type="text" name="username" value="{{ old('username', $server->username) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">API Token</label>
                        <textarea name="api_token" rows="3" placeholder="Leave blank to keep existing token" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-mono text-sm"></textarea>
                        <p class="mt-1 text-xs text-slate-500">Only fill this if you want to update the existing token.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Nameservers</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Primary Nameserver</label>
                        <input type="text" name="nameserver_1" value="{{ old('nameserver_1', $server->nameserver_1) }}" placeholder="ns1.example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Primary Nameserver IP</label>
                        <input type="text" name="nameserver_1_ip" value="{{ old('nameserver_1_ip', $server->nameserver_1_ip) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Secondary Nameserver</label>
                        <input type="text" name="nameserver_2" value="{{ old('nameserver_2', $server->nameserver_2) }}" placeholder="ns2.example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Secondary Nameserver IP</label>
                        <input type="text" name="nameserver_2_ip" value="{{ old('nameserver_2_ip', $server->nameserver_2_ip) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-4">
                <a href="{{ route('admin.servers.index') }}" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-md hover:bg-indigo-500 hover:shadow-lg transition-all">Save Changes</button>
            </div>
        </form>
    </div>
</x-app-layout>
