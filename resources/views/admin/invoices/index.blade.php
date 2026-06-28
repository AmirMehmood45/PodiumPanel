<x-app-layout>
    <x-slot name="header">
        Manage Invoices
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 mb-6">
            <form method="GET" action="{{ route('admin.invoices.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Search Invoice / Client</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Name, or Email" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                        <option value="">All Statuses</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                </div>
                <div class="flex space-x-2">
                    <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-indigo-500 transition-colors text-sm">Filter</button>
                    @if(request()->anyFilled(['search', 'status', 'date_from', 'date_to']))
                        <a href="{{ route('admin.invoices.index') }}" class="w-full text-center bg-slate-200 text-slate-700 rounded-lg px-4 py-2 font-bold shadow-sm hover:bg-slate-300 transition-colors text-sm">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">All Invoices</h2>
                <div class="flex space-x-2">
                    <a href="{{ route('admin.invoices.export', request()->query()) }}" class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        Export CSV
                    </a>
                </div>
            </div>
            
            <form method="POST" action="{{ route('admin.invoices.bulk') }}" id="bulk-action-form">
                @csrf
                <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex items-center space-x-4">
                    <span class="text-sm font-bold text-slate-600">Bulk Actions:</span>
                    <select name="action" class="rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                        <option value="">Select Action...</option>
                        <option value="mark_paid">Mark as Paid</option>
                        <option value="mark_unpaid">Mark as Unpaid</option>
                        <option value="delete">Delete</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-500 transition-colors" onclick="return confirm('Are you sure you want to perform this bulk action?');">Apply</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-4 font-bold w-10">
                                    <input type="checkbox" id="select-all" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </th>
                                <th class="px-6 py-4 font-bold">Invoice #</th>
                                <th class="px-6 py-4 font-bold">Client</th>
                                <th class="px-6 py-4 font-bold">Date / Due</th>
                                <th class="px-6 py-4 font-bold">Total</th>
                                <th class="px-6 py-4 font-bold">Status</th>
                                <th class="px-6 py-4 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($invoices as $invoice)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $invoice->id }}" class="bulk-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    <a href="{{ route('admin.invoices.show', $invoice) }}" class="hover:text-indigo-600">#{{ $invoice->invoice_number }}</a>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $invoice->user->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $invoice->user->email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="whitespace-nowrap">{{ $invoice->created_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-slate-500 border border-slate-200 inline-block px-2 py-0.5 rounded bg-white mt-1">Due: {{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    {{ \App\Helpers\CurrencyHelper::format($invoice->total) }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($invoice->status === 'paid')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 uppercase tracking-wide">Paid</span>
                                    @elseif($invoice->status === 'unpaid')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200 uppercase tracking-wide">Unpaid</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wide">{{ $invoice->status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end space-x-2">
                                        @php
                                            $shareUrl = \Illuminate\Support\Facades\URL::signedRoute('client.invoices.guest', ['invoice' => $invoice->id], now()->addDays(30));
                                        @endphp
                                        <a href="#" onclick="window.open('{{ route('admin.invoices.show', $invoice) }}?print=1', '_blank'); return false;" class="text-slate-500 hover:text-slate-700" title="Print Invoice">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                        </a>
                                        <a href="mailto:?subject={{ urlencode('Invoice #' . $invoice->id) }}&body={{ urlencode('Please find your invoice here: ' . $shareUrl) }}" class="text-sky-500 hover:text-sky-700" title="Email Invoice">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                        </a>
                                        <a href="https://wa.me/?text={{ urlencode('Please find your invoice here: ' . $shareUrl) }}" target="_blank" class="text-emerald-500 hover:text-emerald-700" title="WhatsApp Share">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.5 19.5c.2.2.5.3.8.3s.6-.1.8-.3l2-2c.4-.4.4-1.2 0-1.6l-3-3c-.4-.4-1.2-.4-1.6 0l-1.5 1.5c-1.8-1-3.3-2.5-4.3-4.3l1.5-1.5c.4-.4.4-1.2 0-1.6l-3-3c-.4-.4-1.2-.4-1.6 0l-2 2c-.4.4-.4 1.2 0 1.6 1.5 4 4.5 7 8.5 8.5z"></path></svg>
                                        </a>
                                        <a href="{{ route('admin.invoices.show', $invoice) }}" class="text-indigo-600 hover:text-indigo-900 font-bold text-sm bg-indigo-50 px-3 py-1.5 rounded-lg transition-colors ml-2">Manage</a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <p class="text-lg font-medium">No invoices found.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            @if($invoices->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('select-all').addEventListener('change', function(e) {
            document.querySelectorAll('.bulk-checkbox').forEach(function(checkbox) {
                checkbox.checked = e.target.checked;
            });
        });
    </script>
</x-app-layout>
