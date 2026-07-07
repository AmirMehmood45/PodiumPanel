<x-app-layout>
    <x-slot name="header">
        Manage Nameservers
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-alert type="success" />
        <x-alert type="error" />

        <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                <div class="flex items-center gap-3">
                    <a href="{{ route('client.domains.show', $domain) }}" class="text-slate-400 hover:text-indigo-600 transition-colors" aria-label="Back to domain details">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    </a>
                    <div class="min-w-0">
                        <h2 class="text-xl font-bold text-slate-900 truncate">{{ $domain->domain_name }}</h2>
                        <p class="text-sm text-slate-500 mt-1">DNS delegation changes can take 24-48 hours to propagate.</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('client.domains.dns.update', $domain) }}" method="POST" class="p-5 sm:p-6 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="ns1" class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Nameserver 1</label>
                        <input type="text" name="ns1" id="ns1" value="{{ old('ns1', $nameservers[0] ?? '') }}" class="block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                    </div>
                    <div>
                        <label for="ns2" class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Nameserver 2</label>
                        <input type="text" name="ns2" id="ns2" value="{{ old('ns2', $nameservers[1] ?? '') }}" class="block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                    </div>
                    <div>
                        <label for="ns3" class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Nameserver 3</label>
                        <input type="text" name="ns3" id="ns3" value="{{ old('ns3', $nameservers[2] ?? '') }}" class="block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Optional">
                    </div>
                    <div>
                        <label for="ns4" class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wide">Nameserver 4</label>
                        <input type="text" name="ns4" id="ns4" value="{{ old('ns4', $nameservers[3] ?? '') }}" class="block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Optional">
                    </div>
                </div>

                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <div class="flex gap-3">
                        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008v.008H12V16.5zm9-4.5a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <p>Use authoritative nameserver hostnames only, such as <span class="font-mono font-semibold">ns1.example.com</span>. IP addresses are not valid nameserver values here.</p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2 border-t border-slate-100">
                    <a href="{{ route('client.domains.show', $domain) }}" class="inline-flex items-center justify-center px-5 py-2.5 border border-slate-300 rounded-md text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md shadow-sm text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        Save Nameservers
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
