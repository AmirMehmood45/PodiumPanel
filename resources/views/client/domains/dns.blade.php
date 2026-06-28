<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('client.domains.show', $domain) }}" class="text-slate-400 hover:text-indigo-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            </a>
            <h2 class="font-semibold text-xl text-slate-800 leading-tight">
                {{ __('Manage Nameservers: ') }} {{ $domain->domain_name }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <x-alert type="success" />
            <x-alert type="error" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-slate-200">
                <div class="p-6">
                    <p class="text-slate-600 mb-6 text-sm">
                        Update your domain's nameservers below. Please note that DNS changes can take up to 24-48 hours to fully propagate worldwide.
                    </p>

                    <form action="{{ route('client.domains.dns.update', $domain) }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="ns1" class="block text-sm font-medium text-slate-700">Nameserver 1</label>
                                <input type="text" name="ns1" id="ns1" value="{{ old('ns1', $nameservers[0] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                            </div>
                            <div>
                                <label for="ns2" class="block text-sm font-medium text-slate-700">Nameserver 2</label>
                                <input type="text" name="ns2" id="ns2" value="{{ old('ns2', $nameservers[1] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                            </div>
                            <div>
                                <label for="ns3" class="block text-sm font-medium text-slate-700">Nameserver 3 (Optional)</label>
                                <input type="text" name="ns3" id="ns3" value="{{ old('ns3', $nameservers[2] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                            <div>
                                <label for="ns4" class="block text-sm font-medium text-slate-700">Nameserver 4 (Optional)</label>
                                <input type="text" name="ns4" id="ns4" value="{{ old('ns4', $nameservers[3] ?? '') }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-slate-100">
                            <button type="submit" class="inline-flex items-center px-6 py-3 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Save Nameservers
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
