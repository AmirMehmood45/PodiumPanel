<x-app-layout>
    <x-slot name="header">
        Register Domain
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        @if(session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-lg border border-rose-100 font-medium">
            {{ session('error') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Find a Domain</h2>
                    <p class="text-sm text-slate-500 mt-1">Search availability, choose a term, and generate the registration invoice.</p>
                </div>
                <a href="{{ route('client.domains.index') }}" class="hidden sm:inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-indigo-600">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    My Domains
                </a>
            </div>

            <div class="p-5 sm:p-6">
                <form action="{{ route('client.domains.search') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                    <label for="domain" class="sr-only">Domain name</label>
                    <input type="text" id="domain" name="domain" value="{{ request('domain') }}" placeholder="example.com" class="flex-1 rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 px-5 rounded-md shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" /></svg>
                        Search
                    </button>
                </form>
            </div>
        </div>

        @if(request()->has('domain'))
            <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="p-5 sm:p-6">
                    @if($available)
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-5">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                                <div class="flex items-start gap-4 min-w-0">
                                    <div class="w-11 h-11 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-emerald-800 uppercase tracking-wide">Available</div>
                                        <h3 class="text-2xl font-bold text-slate-900 truncate mt-1">{{ $query }}</h3>
                                        <p class="text-sm text-emerald-700 mt-1">Register this domain now and pay the generated invoice to activate it.</p>
                                    </div>
                                </div>

                                <form action="{{ route('client.domains.store') }}" method="POST" class="flex flex-col sm:flex-row gap-3 lg:justify-end">
                                    @csrf
                                    <input type="hidden" name="domain_name" value="{{ $query }}">
                                    <label for="years" class="sr-only">Registration term</label>
                                    <select id="years" name="years" class="rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="1">1 Year</option>
                                        <option value="2">2 Years</option>
                                        <option value="3">3 Years</option>
                                        <option value="5">5 Years</option>
                                    </select>
                                    <button type="submit" class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2.5 px-5 rounded-md shadow-sm transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                        Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-5">
                            <div class="flex items-start gap-4">
                                <div class="w-11 h-11 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-rose-800 uppercase tracking-wide">Unavailable</div>
                                    <h3 class="text-2xl font-bold text-slate-900 truncate mt-1">{{ $query }}</h3>
                                    <p class="text-sm text-rose-700 mt-1">This domain is already taken. Try a different name or extension.</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-200 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Domain Pricing</h2>
                <p class="text-sm text-slate-500 mt-1">Current registration, transfer, and renewal prices by extension.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">TLD</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Register</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Transfer</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wide">Renew</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @foreach($pricing as $tld => $price)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 font-bold text-slate-900">{{ $tld }}</td>
                            <td class="px-6 py-4 text-sm text-slate-700">{{ \App\Helpers\CurrencyHelper::format($price['register']) }}</td>
                            <td class="px-6 py-4 text-sm text-slate-700">{{ \App\Helpers\CurrencyHelper::format($price['transfer']) }}</td>
                            <td class="px-6 py-4 text-sm text-slate-700">{{ \App\Helpers\CurrencyHelper::format($price['renew']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
