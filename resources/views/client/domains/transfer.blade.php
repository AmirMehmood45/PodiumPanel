<x-app-layout>
    <x-slot name="header">
        Transfer Domain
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
                    <h2 class="text-lg font-bold text-slate-900">Start a Transfer</h2>
                    <p class="text-sm text-slate-500 mt-1">Generate a transfer invoice and submit the transfer after payment.</p>
                </div>
                <a href="{{ route('client.domains.index') }}" class="hidden sm:inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-indigo-600">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    My Domains
                </a>
            </div>

            <form action="{{ route('client.domains.transfer.process') }}" method="POST" class="p-5 sm:p-6 space-y-5">
                @csrf
                <div>
                    <label for="domain_name" class="block text-sm font-bold text-slate-700">Domain Name</label>
                    <input type="text" id="domain_name" name="domain_name" value="{{ old('domain_name') }}" placeholder="example.com" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono" required>
                    @error('domain_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="years" class="block text-sm font-bold text-slate-700">Transfer Term</label>
                        <select id="years" name="years" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" {{ old('years', 1) == $i ? 'selected' : '' }}>{{ $i }} Year{{ $i > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                        @error('years')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="epp_code" class="block text-sm font-bold text-slate-700">EPP / Auth Code</label>
                        <input type="text" id="epp_code" name="epp_code" value="{{ old('epp_code') }}" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                        @error('epp_code')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200">
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">Transfer Pricing</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-white text-xs text-slate-500 uppercase tracking-wide">
                                <tr>
                                    <th class="px-5 py-3 text-left font-bold">TLD</th>
                                    <th class="px-5 py-3 text-left font-bold">Transfer</th>
                                    <th class="px-5 py-3 text-left font-bold">Renew</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($pricing as $tld => $price)
                                    <tr>
                                        <td class="px-5 py-3 font-bold text-slate-900">{{ $tld }}</td>
                                        <td class="px-5 py-3 text-slate-700">{{ \App\Helpers\CurrencyHelper::format($price['transfer'] ?? 15.00) }}</td>
                                        <td class="px-5 py-3 text-slate-700">{{ \App\Helpers\CurrencyHelper::format($price['renew'] ?? 15.00) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-5 border-t border-slate-200 flex justify-end gap-3">
                    <a href="{{ route('client.domains.index') }}" class="inline-flex justify-center py-2 px-4 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2 px-5 rounded-md shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                        Generate Transfer Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
