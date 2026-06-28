<x-app-layout>
    <div class="max-w-7xl mx-auto space-y-8">
        
        <div class="flex justify-between items-center">
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Account Funding</h1>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 text-emerald-600 p-4 rounded-xl border border-emerald-100 flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 text-rose-600 p-4 rounded-xl border border-rose-100 flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Balance Card -->
            <div class="md:col-span-1 space-y-6">
                <div class="bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-2xl shadow-sm border border-indigo-600 p-8 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-10">
                        <svg class="w-32 h-32" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <div class="relative z-10">
                        <h3 class="text-indigo-100 font-medium tracking-wider uppercase text-sm mb-2">Available Balance</h3>
                        <div class="text-5xl font-black">{{ \App\Helpers\CurrencyHelper::format($accountBalance ?? 0) }}</div>
                        <p class="text-indigo-200 text-sm mt-4">Credits are automatically applied to new invoices.</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Add Funds</h3>
                    <form action="{{ route('client.funds.store') }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="amount" value="Amount" />
                                <div class="relative mt-1">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-slate-500 sm:text-sm">{{ \App\Models\Setting::where('key', 'currency_symbol')->value('value') ?? '$' }}</span>
                                    </div>
                                    <input type="number" name="amount" id="amount" class="block w-full pl-7 rounded-md border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="0.00" min="10" max="5000" step="0.01" required>
                                </div>
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="gateway" value="Payment Method" />
                                <select id="gateway" name="gateway" class="mt-1 block w-full rounded-md border-slate-300 py-2 pl-3 pr-10 text-base focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm">
                                    <option value="stripe">Credit Card (Stripe)</option>
                                    <option value="paypal">PayPal</option>
                                </select>
                                <x-input-error :messages="$errors->get('gateway')" class="mt-2" />
                            </div>

                            <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Proceed to Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="md:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                        <h2 class="text-lg font-bold text-slate-900">Transaction History</h2>
                    </div>
                    @if($transactions->isEmpty())
                        <div class="p-12 text-center text-slate-500">
                            <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="mt-2 font-medium">No transactions found.</p>
                        </div>
                    @else
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100">
                                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Date</th>
                                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Description</th>
                                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Amount</th>
                                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($transactions as $txn)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-4 px-6 text-slate-500">{{ $txn->created_at->format('M d, Y H:i') }}</td>
                                    <td class="py-4 px-6 text-slate-900 font-medium">{{ $txn->description }}</td>
                                    <td class="py-4 px-6 text-slate-900 font-medium @if($txn->type == 'add') text-emerald-600 @else text-rose-600 @endif">
                                        {{ $txn->type == 'add' ? '+' : '-' }} {{ \App\Helpers\CurrencyHelper::format($txn->amount) }}
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold uppercase">Success</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if($transactions->hasPages())
                        <div class="p-4 border-t border-slate-100">
                            {{ $transactions->links() }}
                        </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
