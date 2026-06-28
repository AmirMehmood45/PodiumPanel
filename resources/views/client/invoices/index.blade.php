<x-app-layout>
<div class="max-w-6xl mx-auto space-y-8">
    <div class="flex justify-between items-center flex-wrap gap-4">
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">My Invoices</h1>
        <form method="GET" action="{{ route('client.invoices.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Invoice #" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Statuses</option>
                <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
            <button type="submit" class="bg-white px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <form action="{{ route('client.invoices.bulk-confirm') }}" method="POST" id="bulkPayForm">
                @csrf
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center hidden" id="bulkActionsBar">
                    <span class="text-sm font-medium text-slate-700"><span id="selectedCount">0</span> invoices selected</span>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors">Pay Selected</button>
                </div>
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider w-12">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        </th>
                        <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Invoice #</th>
                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Invoice Date</th>
                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Due Date</th>
                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Total</th>
                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                    <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($invoices as $invoice)
                <tr class="hover:bg-slate-50 transition-colors group">
                    <td class="py-4 px-6">
                        @if($invoice->status === 'unpaid')
                            <input type="checkbox" name="invoice_ids[]" value="{{ $invoice->id }}" class="invoice-checkbox rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        @endif
                    </td>
                    <td class="py-4 px-6 text-slate-900 font-medium">#{{ $invoice->id }}</td>
                    <td class="py-4 px-6 text-slate-500">{{ $invoice->created_at->format('M d, Y') }}</td>
                    <td class="py-4 px-6 text-slate-500">{{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}</td>
                    <td class="py-4 px-6 text-slate-900 font-medium">{{ \App\Helpers\CurrencyHelper::format($invoice->total) }}</td>
                    <td class="py-4 px-6">
                        @if($invoice->status === 'paid')
                            <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold uppercase">Paid</span>
                        @elseif($invoice->status === 'cancelled')
                            <span class="px-3 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-bold uppercase">Cancelled</span>
                        @else
                            <span class="px-3 py-1 bg-rose-100 text-rose-700 rounded-full text-xs font-bold uppercase">Unpaid</span>
                        @endif
                    </td>
                    <td class="py-4 px-6 text-right">
                        <a href="{{ route('client.invoices.show', $invoice) }}" class="inline-flex items-center justify-center px-4 py-2 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                            View Invoice
                        </a>
                        <a href="{{ route('client.invoices.print', $invoice) }}" target="_blank" class="inline-flex items-center justify-center px-4 py-2 ml-2 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                            Print
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-12 text-center text-slate-500">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="w-12 h-12 text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <p class="text-lg font-medium text-slate-900">No invoices found</p>
                            <p class="text-sm mt-1">You don't have any billing history yet.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </table>
            </form>
        </div>

        @if($invoices->hasPages())
            <div class="mt-6">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.invoice-checkbox');
            const bulkActionsBar = document.getElementById('bulkActionsBar');
            const selectedCount = document.getElementById('selectedCount');

            function updateBulkBar() {
                const count = document.querySelectorAll('.invoice-checkbox:checked').length;
                selectedCount.textContent = count;
                if (count > 0) {
                    bulkActionsBar.classList.remove('hidden');
                } else {
                    bulkActionsBar.classList.add('hidden');
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    checkboxes.forEach(cb => {
                        cb.checked = selectAll.checked;
                    });
                    updateBulkBar();
                });
            }

            checkboxes.forEach(cb => {
                cb.addEventListener('change', updateBulkBar);
            });
        });
    </script>
    @endpush
</x-app-layout>
