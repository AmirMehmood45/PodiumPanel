<x-app-layout>
    <x-slot name="header">
        Add New Server
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.servers.store') }}" method="POST" class="space-y-8">
            @csrf
            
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
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. US-EAST-01" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Hostname</label>
                        <input type="text" name="hostname" value="{{ old('hostname') }}" placeholder="host.example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">IP Address</label>
                        <input type="text" name="ip_address" value="{{ old('ip_address') }}" placeholder="192.168.1.1" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Control Panel Type</label>
                        <select name="type" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="cpanel" {{ old('type') == 'cpanel' ? 'selected' : '' }}>cPanel / WHM</option>
                            <option value="plesk" {{ old('type') == 'plesk' ? 'selected' : '' }}>Plesk</option>
                            <option value="directadmin" {{ old('type') == 'directadmin' ? 'selected' : '' }}>DirectAdmin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Max Accounts Limit</label>
                        <input type="number" name="max_accounts" value="{{ old('max_accounts', 100) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">API Connection Settings</h2>
                
                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Username</label>
                        <input type="text" name="username" value="{{ old('username', 'root') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                        <p class="mt-1 text-xs text-slate-500">Usually 'root' for WHM</p>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">API Token</label>
                        <textarea name="api_token" rows="3" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-mono text-sm" required>{{ old('api_token') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">WHM API Token (Not the root password). Will be encrypted in the database.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Nameservers</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Primary Nameserver</label>
                        <input type="text" name="nameserver_1" value="{{ old('nameserver_1') }}" placeholder="ns1.example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Primary Nameserver IP</label>
                        <input type="text" name="nameserver_1_ip" value="{{ old('nameserver_1_ip') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Secondary Nameserver</label>
                        <input type="text" name="nameserver_2" value="{{ old('nameserver_2') }}" placeholder="ns2.example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Secondary Nameserver IP</label>
                        <input type="text" name="nameserver_2_ip" value="{{ old('nameserver_2_ip') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-4">
                <a href="{{ route('admin.servers.index') }}" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-md hover:bg-indigo-500 hover:shadow-lg transition-all">Test Connection & Save</button>
            </div>
        </form>
    </div>
</x-app-layout>
