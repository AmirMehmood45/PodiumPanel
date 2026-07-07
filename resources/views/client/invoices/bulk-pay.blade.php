<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-8">
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Bulk Invoice Payment</h1>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden p-6">
            <h2 class="text-lg font-semibold mb-4">Selected Invoices</h2>
            <ul class="divide-y divide-slate-100 mb-6">
                @foreach($invoices as $invoice)
                    <li class="py-3 flex justify-between items-center">
                        <span class="font-medium">Invoice #{{ $invoice->id }}</span>
                        <span class="text-slate-600">{{ \App\Helpers\CurrencyHelper::format($invoice->balance_due) }}</span>
                    </li>
                @endforeach
                <li class="py-3 flex justify-between items-center font-bold text-lg border-t border-slate-200 mt-2 pt-4">
                    <span>Total Due</span>
                    <span>{{ \App\Helpers\CurrencyHelper::format($total) }}</span>
                </li>
            </ul>

            <form action="{{ route('client.invoices.bulk-process') }}" method="POST">
                @csrf
                <input type="hidden" name="invoice_ids" value="{{ implode(',', $invoices->pluck('id')->toArray()) }}">

                <div class="space-y-4">
                    <h3 class="font-semibold text-slate-800">Select Payment Method</h3>
                    
                    <label class="flex items-center p-4 border border-slate-200 rounded-lg cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="gateway" value="stripe" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300" required>
                        <span class="ml-3 flex flex-col">
                            <span class="font-medium text-slate-900">Credit Card (Stripe)</span>
                            <span class="text-sm text-slate-500">Pay securely using your credit or debit card.</span>
                        </span>
                    </label>

                    <label class="flex items-center p-4 border border-slate-200 rounded-lg cursor-pointer hover:bg-slate-50">
                        <input type="radio" name="gateway" value="credit" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300" {{ auth()->user()->getOwnerId() ? (\App\Models\User::find(auth()->user()->getOwnerId())->balance >= $total ? '' : 'disabled') : '' }}>
                        <span class="ml-3 flex flex-col">
                            <span class="font-medium text-slate-900">Account Credit Balance</span>
                            <span class="text-sm text-slate-500">
                                Current Balance: {{ \App\Helpers\CurrencyHelper::format(\App\Models\User::find(auth()->user()->getOwnerId())->balance) }}
                                @if(\App\Models\User::find(auth()->user()->getOwnerId())->balance < $total)
                                    <span class="text-rose-500 ml-2">(Insufficient balance)</span>
                                @endif
                            </span>
                        </span>
                    </label>
                </div>

                <div class="mt-8 flex justify-end gap-4">
                    <a href="{{ route('client.invoices.index') }}" class="px-6 py-2 border border-slate-300 text-slate-700 rounded-lg font-medium hover:bg-slate-50 transition-colors">Cancel</a>
                    <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg font-bold shadow-sm hover:bg-indigo-500 transition-colors">
                        Pay {{ \App\Helpers\CurrencyHelper::format($total) }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
