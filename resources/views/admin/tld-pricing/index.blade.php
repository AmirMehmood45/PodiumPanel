<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('TLD Pricing Matrix') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(session('success'))
                <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-md">
                    <div class="flex items-center">
                        <svg class="h-5 w-5 text-emerald-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <p class="text-emerald-700 font-medium">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-md">
                    <ul class="list-disc list-inside text-red-700 text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Add New TLD Form -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-slate-200 mb-8">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center">
                    <svg class="w-5 h-5 text-indigo-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                    <h3 class="font-bold text-slate-700">Add New TLD</h3>
                </div>
                <div class="p-6">
                    <form action="{{ route('admin.tld-pricing.store') }}" method="POST">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Extension</label>
                                <div class="mt-1 flex rounded-md shadow-sm">
                                    <span class="inline-flex items-center px-3 rounded-l-md border border-r-0 border-slate-300 bg-slate-50 text-slate-500 sm:text-sm">
                                        .
                                    </span>
                                    <input type="text" name="extension" class="flex-1 min-w-0 block w-full px-3 py-2 rounded-none rounded-r-md focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm border-slate-300" placeholder="com" required>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Register Price ({{ \App\Helpers\CurrencyHelper::getSymbol() }})</label>
                                <input type="number" step="0.01" min="0" name="register_price" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-slate-300 rounded-md" value="9.99" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Renew Price ({{ \App\Helpers\CurrencyHelper::getSymbol() }})</label>
                                <input type="number" step="0.01" min="0" name="renew_price" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-slate-300 rounded-md" value="12.99" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Transfer Price ({{ \App\Helpers\CurrencyHelper::getSymbol() }})</label>
                                <input type="number" step="0.01" min="0" name="transfer_price" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-slate-300 rounded-md" value="9.99" required>
                            </div>
                            <div class="flex flex-col justify-end">
                                <button type="submit" class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Add TLD
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing TLDs Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-slate-200">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-slate-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                        <h3 class="font-bold text-slate-700">TLD Pricing Matrix</h3>
                    </div>
                    <form action="{{ route('admin.tld-pricing.index') }}" method="GET" class="flex items-center space-x-2">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" name="search" value="{{ request('search') }}" class="block w-full pl-10 pr-3 py-2 border border-slate-300 rounded-lg leading-5 bg-white placeholder-slate-500 focus:outline-none focus:placeholder-slate-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" placeholder="Search extension...">
                        </div>
                        <button type="submit" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg border border-slate-300 transition-colors">
                            Filter
                        </button>
                        @if(request()->has('search'))
                            <a href="{{ route('admin.tld-pricing.index') }}" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 text-slate-500 text-sm font-medium rounded-lg border border-slate-200 transition-colors">
                                Clear
                            </a>
                        @endif
                    </form>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-white">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Extension</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Register Price</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Renew Price</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Transfer Price</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @forelse($pricings as $tld)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold text-indigo-600 font-mono">{{ $tld->extension }}</div>
                                </td>
                                <form action="{{ route('admin.tld-pricing.update', $tld) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <span class="text-slate-500 mr-1">{{ \App\Helpers\CurrencyHelper::getSymbol() }}</span>
                                            <input type="number" step="0.01" min="0" name="register_price" value="{{ $tld->register_price }}" class="block w-24 border-slate-300 rounded-md sm:text-sm py-1">
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <span class="text-slate-500 mr-1">{{ \App\Helpers\CurrencyHelper::getSymbol() }}</span>
                                            <input type="number" step="0.01" min="0" name="renew_price" value="{{ $tld->renew_price }}" class="block w-24 border-slate-300 rounded-md sm:text-sm py-1">
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <span class="text-slate-500 mr-1">{{ \App\Helpers\CurrencyHelper::getSymbol() }}</span>
                                            <input type="number" step="0.01" min="0" name="transfer_price" value="{{ $tld->transfer_price }}" class="block w-24 border-slate-300 rounded-md sm:text-sm py-1">
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button type="submit" class="text-emerald-600 hover:text-emerald-900 bg-emerald-50 px-3 py-1 rounded-md font-bold text-xs uppercase tracking-wider border border-emerald-200 hover:bg-emerald-100 transition-colors mr-2">Save</button>
                                </form>
                                <form action="{{ route('admin.tld-pricing.destroy', $tld) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900 bg-red-50 px-3 py-1 rounded-md font-bold text-xs uppercase tracking-wider border border-red-200 hover:bg-red-100 transition-colors" onclick="return confirm('Are you sure you want to remove this TLD from the pricing matrix?')">Remove</button>
                                </form>
                                    </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <svg class="mx-auto h-12 w-12 text-slate-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <p class="text-slate-500 text-lg">No TLD pricing configured yet.</p>
                                    <p class="text-slate-400 text-sm mt-1">Use the form above to add your first domain extension.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($pricings->hasPages())
                    <div class="px-6 py-4 border-t border-slate-200 bg-white">
                        {{ $pricings->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
