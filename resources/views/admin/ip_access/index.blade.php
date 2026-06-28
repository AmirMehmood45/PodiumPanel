<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">IP Access Control</h1>
                <p class="mt-1 text-sm text-slate-500">Manage whitelisted and blacklisted IP addresses.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl shadow-sm flex items-center">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl shadow-sm">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                    <li class="font-bold">{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-1">
                <form action="{{ route('admin.ip_access.store') }}" method="POST" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                    @csrf
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Add New Rule</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-bold text-slate-700 mb-1">IP Address</label>
                        <input type="text" name="ip_address" required class="w-full rounded-xl border-slate-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="e.g. 192.168.1.1">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-bold text-slate-700 mb-1">Type</label>
                        <select name="type" required class="w-full rounded-xl border-slate-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="blacklist">Blacklist (Ban)</option>
                            <option value="whitelist">Whitelist (Bypass Checks)</option>
                        </select>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-700 mb-1">Notes</label>
                        <input type="text" name="notes" class="w-full rounded-xl border-slate-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Optional notes">
                    </div>
                    <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-2.5 rounded-xl shadow transition-colors">
                        Add Rule
                    </button>
                </form>
            </div>
            
            <div class="lg:col-span-2">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-bold">
                            <tr>
                                <th class="px-6 py-4">IP Address</th>
                                <th class="px-6 py-4">Type</th>
                                <th class="px-6 py-4">Notes</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ipAccesses as $access)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    {{ $access->ip_address }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($access->type === 'whitelist')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wide">Whitelist</span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-rose-100 text-rose-700 uppercase tracking-wide">Blacklist</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-slate-500">
                                    {{ $access->notes ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form action="{{ route('admin.ip_access.destroy', $access) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-900 font-bold text-sm bg-rose-50 px-3 py-1.5 rounded-lg transition-colors" onclick="return confirm('Remove this rule?')">Remove</button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-500">
                                    <p class="text-lg font-medium">No IP rules configured.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
