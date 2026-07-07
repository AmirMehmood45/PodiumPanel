<x-app-layout>
    <x-slot name="header">
        <span class="print:hidden">Invoice #{{ $invoice->id }}</span>
    </x-slot>

    <style>
        @media print {
            body {
                background: white !important;
            }
            /* Hide all sidebar, header, and unnecessary wrapper elements */
            nav, aside, header, .print\:hidden, .transactions-section, .actions-column {
                display: none !important;
            }
            /* Force the main container to take up full space without padding/margins */
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
            .max-w-7xl {
                max-width: 100% !important;
            }
            /* Make the invoice area full width, remove borders and shadows */
            #invoice-printable-area {
                width: 100% !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            /* Hide the action buttons container above the invoice */
            #invoice-printable-area ~ *, #invoice-printable-area-wrapper ~ * {
                display: none !important;
            }
            .actions-buttons {
                display: none !important;
            }
            
            /* Enterprise repeating header/footer */
            table.print-container {
                width: 100%;
            }
            thead.print-header {
                display: table-header-group;
            }
            tfoot.print-footer {
                display: table-footer-group;
            }
            
            /* Page margins for printing */
            @page {
                margin: 1.5cm;
            }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-8">
        
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="flex justify-end space-x-3 mb-4 print:hidden">
            @php
                $shareUrl = \Illuminate\Support\Facades\URL::signedRoute('client.invoices.guest', ['invoice' => $invoice->id], now()->addDays(30));
            @endphp
            <button type="button" data-print-page class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print
            </button>
            <a href="mailto:?subject={{ urlencode('Invoice #' . $invoice->id) }}&body={{ urlencode('Please find your invoice here: ' . $shareUrl) }}" class="bg-sky-50 border border-sky-100 hover:bg-sky-100 text-sky-700 px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                Email
            </a>
            <a href="https://wa.me/?text={{ urlencode('Please find your invoice here: ' . $shareUrl) }}" target="_blank" class="bg-emerald-50 border border-emerald-100 hover:bg-emerald-100 text-emerald-700 px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.5 19.5c.2.2.5.3.8.3s.6-.1.8-.3l2-2c.4-.4.4-1.2 0-1.6l-3-3c-.4-.4-1.2-.4-1.6 0l-1.5 1.5c-1.8-1-3.3-2.5-4.3-4.3l1.5-1.5c.4-.4.4-1.2 0-1.6l-3-3c-.4-.4-1.2-.4-1.6 0l-2 2c-.4.4-.4 1.2 0 1.6 1.5 4 4.5 7 8.5 8.5z"></path></svg>
                WhatsApp
            </a>
            <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 px-4 py-2 rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                PDF
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: Invoice Details -->
            <div class="lg:col-span-2 space-y-8">
                @php
                    $companyName = \App\Models\Setting::where('key', 'company_name')->value('value') ?? config('app.name', '');
                    $companyAddress = \App\Models\Setting::where('key', 'company_address')->value('value') ?? '';
                    $companyVat = \App\Models\Setting::where('key', 'company_vat')->value('value');
                    $companyLogo = \App\Models\Setting::where('key', 'company_logo')->value('value');
                    $invoiceHeader = \App\Models\Setting::where('key', 'invoice_header')->value('value') ?? 'Tax Invoice';
                    $invoiceFooter = \App\Models\Setting::where('key', 'invoice_footer')->value('value') ?? '';
                @endphp
                <div class="bg-white rounded-none sm:rounded-xl shadow-xl border border-slate-200 overflow-hidden relative" id="invoice-printable-area">
                    <!-- Faint Watermark Background -->
                    <div class="absolute inset-0 flex items-center justify-center opacity-5 pointer-events-none hidden print:flex">
                        @if($companyLogo)
                            <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="Watermark" class="w-2/3 h-2/3 object-contain grayscale">
                        @else
                            <div class="text-slate-900 font-black" style="font-size: 8rem; transform: rotate(-30deg);">{{ $companyName }}</div>
                        @endif
                    </div>

                    <div class="p-10 sm:p-16 relative">
                        <!-- Header (Logo right) -->
                        <div class="flex flex-col sm:flex-row justify-between items-start border-b-[3px] border-slate-900 pb-8 mb-8 gap-6 sm:gap-0">
                            <div>
                                <h2 class="text-4xl font-black text-slate-900 tracking-tight uppercase">{{ $invoiceHeader ?? 'Invoice' }}</h2>
                                <p class="text-slate-500 font-bold text-lg mt-1 tracking-wider">#{{ $invoice->invoice_number ?? $invoice->id }}</p>
                            </div>
                            <div class="text-right sm:ml-auto">
                                @if($companyLogo)
                                    <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="{{ $companyName }}" class="h-16 object-contain ml-auto">
                                @else
                                    <h2 class="text-3xl font-black tracking-tight text-slate-900 flex items-center justify-end gap-3">
                                        {{ $companyName }}
                                    </h2>
                                    <p class="text-[11px] font-bold text-amber-500 print:text-slate-500 tracking-[0.2em] uppercase mt-1 text-right">Webhosting</p>
                                @endif
                            </div>
                        </div>

                        <!-- Addresses & Info -->
                        <div class="flex flex-col sm:flex-row justify-between mb-12 gap-10 sm:gap-0">
                            <div class="w-full sm:w-1/2 space-y-4">
                                <p class="text-xs text-slate-600 font-medium underline decoration-slate-300 underline-offset-4 mb-5">
                                    {{ $companyName }} @if($companyAddress) - {{ str_replace("\n", " - ", $companyAddress) }} @endif
                                </p>
                                
                                <div class="text-slate-900 leading-relaxed font-bold text-lg">
                                    {{ $invoice->client->first_name ?? $invoice->user->name }} {{ $invoice->client->last_name ?? '' }}<br>
                                    {{ $invoice->client->address ?? $invoice->user->address ?? 'No Address Provided' }}<br>
                                    {{ $invoice->client->city ?? $invoice->user->city ?? 'City' }}, {{ $invoice->client->state ?? $invoice->user->state ?? 'State' }} {{ $invoice->client->zip ?? $invoice->user->zip ?? 'ZIP' }}<br>
                                    {{ $invoice->client->country ?? $invoice->user->country ?? 'Country' }}
                                </div>
                            </div>

                            <div class="w-full sm:w-1/3 text-slate-800 text-sm">
                                <table class="w-full text-left">
                                    <tbody>
                                        <tr>
                                            <td class="py-1 text-slate-600 pr-4">Invoice Date:</td>
                                            <td class="py-1 font-bold">{{ $invoice->created_at->format('d.m.Y') }}</td>
                                        </tr>
                                        <tr>
                                            <td class="py-1 text-slate-600 pr-4">Due Date:</td>
                                            <td class="py-1 font-bold">{{ \Carbon\Carbon::parse($invoice->due_date)->format('d.m.Y') }}</td>
                                        </tr>
                                        <tr>
                                            <td class="py-1 text-slate-600 pr-4">Client Number:</td>
                                            <td class="py-1 font-bold">{{ $invoice->user_id }}</td>
                                        </tr>
                                        <tr>
                                            <td class="py-1 text-slate-600 pr-4 pt-2">Invoice #</td>
                                            <td class="py-1 font-black text-base pt-2">{{ $invoice->id }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Title -->
                        <div class="mb-10">
                            <div class="flex items-center gap-4 mb-8">
                                <div class="h-[2px] bg-slate-900 w-8"></div>
                                <h1 class="text-2xl font-normal text-slate-900">Invoice</h1>
                            </div>
                            
                            <p class="text-slate-900 font-bold mb-4">Dear {{ $invoice->client->first_name ?? $invoice->user->name }} {{ $invoice->client->last_name ?? '' }},</p>
                            <p class="text-slate-700 leading-relaxed max-w-3xl">we would like to thank you for your trust in our services and hereby allow us to charge you for the following positions:</p>
                        </div>

                        <!-- Table -->
                        <div class="mb-12 overflow-x-auto print:overflow-visible">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-100 border border-slate-200 print:border-slate-300">
                                        <th class="py-3 px-5 text-sm font-bold text-slate-900 w-3/4">Description</th>
                                        <th class="py-3 px-5 text-sm font-bold text-slate-900 w-1/4 border-l border-slate-200 print:border-slate-300 text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="border border-slate-200 print:border-slate-300 text-slate-800">
                                    @forelse($invoice->items as $index => $item)
                                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' }} border-b border-slate-200 print:border-slate-300">
                                        <td class="py-4 px-5 text-sm leading-relaxed">{!! nl2br(e($item->description)) !!}</td>
                                        <td class="py-4 px-5 text-sm font-medium border-l border-slate-200 print:border-slate-300 text-center align-middle">{{ \App\Helpers\CurrencyHelper::format($item->amount) }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="2" class="py-4 text-center text-slate-500 border-b border-slate-200">No items on this invoice.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($invoice->adjustments->count() > 0)
                        <div class="mb-12 overflow-x-auto print:hidden">
                            <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider mb-3">Statement Adjustments</h3>
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-slate-100 border border-slate-200">
                                        <th class="py-2 px-4 font-bold text-slate-900">Type</th>
                                        <th class="py-2 px-4 font-bold text-slate-900">Reason</th>
                                        <th class="py-2 px-4 font-bold text-slate-900 text-right">Delta</th>
                                        <th class="py-2 px-4 font-bold text-slate-900 text-right">Balance</th>
                                    </tr>
                                </thead>
                                <tbody class="border border-slate-200 divide-y divide-slate-100">
                                    @foreach($invoice->adjustments as $adjustment)
                                    <tr>
                                        <td class="py-3 px-4 font-bold text-slate-900">{{ str_replace('_', ' ', ucfirst($adjustment->type)) }}</td>
                                        <td class="py-3 px-4 text-slate-600">{{ $adjustment->reason }}</td>
                                        <td class="py-3 px-4 font-bold text-right {{ $adjustment->total_delta < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ \App\Helpers\CurrencyHelper::format($adjustment->total_delta) }}</td>
                                        <td class="py-3 px-4 font-bold text-right">{{ \App\Helpers\CurrencyHelper::format($adjustment->balance_after) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif

                        <!-- Totals -->
                        <div class="flex justify-end mb-16">
                            <table class="w-full sm:w-[50%] text-sm text-slate-800 border-collapse border border-slate-200 print:border-slate-300">
                                <tbody>
                                    <tr class="bg-slate-50">
                                        <td class="py-2.5 px-5 text-right font-bold w-[65%] border-b border-slate-200 print:border-slate-300">Sub Total</td>
                                        <td class="py-2.5 px-5 text-center font-medium border-l border-b border-slate-200 print:border-slate-300 w-[35%]">{{ \App\Helpers\CurrencyHelper::format($invoice->subtotal) }}</td>
                                    </tr>
                                    @if($invoice->tax > 0)
                                    <tr class="bg-slate-100">
                                        <td class="py-2.5 px-5 text-right font-bold border-b border-slate-200 print:border-slate-300">Tax ({{ $invoice->tax_rate ?? 19.00 }}% MwSt.)</td>
                                        <td class="py-2.5 px-5 text-center font-medium border-l border-b border-slate-200 print:border-slate-300">{{ \App\Helpers\CurrencyHelper::format($invoice->tax) }}</td>
                                    </tr>
                                    @endif
                                    <tr class="bg-slate-200 print:bg-slate-100">
                                        <td class="py-3.5 px-5 text-right font-black text-slate-900 text-base border-b border-slate-200">Total</td>
                                        <td class="py-3.5 px-5 text-center font-black text-slate-900 text-base border-l border-b border-slate-200 print:border-slate-300">{{ \App\Helpers\CurrencyHelper::format($invoice->total) }}</td>
                                    </tr>
                                    @if($invoice->paid_amount > 0)
                                    <tr class="bg-emerald-50 print:bg-white">
                                        <td class="py-2.5 px-5 text-right font-bold text-emerald-700 border-b border-slate-200 print:border-slate-300">Payments Received</td>
                                        <td class="py-2.5 px-5 text-center font-bold text-emerald-700 border-l border-b border-slate-200 print:border-slate-300">{{ \App\Helpers\CurrencyHelper::format($invoice->paid_amount) }}</td>
                                    </tr>
                                    <tr class="bg-amber-50 print:bg-white">
                                        <td class="py-2.5 px-5 text-right font-black text-amber-800">Balance Due</td>
                                        <td class="py-2.5 px-5 text-center font-black text-amber-800 border-l border-slate-200 print:border-slate-300">{{ \App\Helpers\CurrencyHelper::format($invoice->balance_due) }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer Section -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-[11px] leading-relaxed text-slate-600 mt-24 pt-8 border-t border-slate-200 print:border-slate-300 hidden print:grid">
                            <div>
                                <h4 class="font-bold text-slate-900 mb-2 text-xs">Company</h4>
                                <p>{{ $companyName }}</p>
                                @if($companyAddress)
                                    {!! nl2br(e($companyAddress)) !!}
                                @endif
                                @if($companyVat)
                                    <p class="mt-2">VAT: {{ $companyVat }}</p>
                                @endif
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 mb-2 text-xs">Payment Information</h4>
                                @php
                                    $bankDetails = \App\Models\Setting::where('key', 'bank_details')->value('value') ?? 'No bank details provided.';
                                @endphp
                                {!! nl2br(e($bankDetails)) !!}
                            </div>
                            <div class="relative">
                                <h4 class="font-bold text-slate-900 mb-2 text-xs">Contact</h4>
                                @php
                                    $companyPhone = \App\Models\Setting::where('key', 'company_phone')->value('value');
                                    $companyEmail = \App\Models\Setting::where('key', 'company_email')->value('value');
                                @endphp
                                @if($companyPhone)<p>Phone: {{ $companyPhone }}</p>@endif
                                @if($companyEmail)<p>Email: {{ $companyEmail }}</p>@endif
                                <p>Web: {{ request()->getSchemeAndHttpHost() }}</p>
                                
                                <div class="absolute bottom-0 right-0 text-slate-500 font-medium">
                                    Invoice {{ $invoice->id }} Page 1 / 1
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transactions -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden print:hidden">
                    <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                        <h2 class="text-lg font-bold text-slate-900">Transactions</h2>
                    </div>
                    <div class="p-6">
                        @if($invoice->transactions && $invoice->transactions->count() > 0)
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-2 font-bold">Date</th>
                                    <th class="py-2 font-bold">Gateway</th>
                                    <th class="py-2 font-bold">Transaction ID</th>
                                    <th class="py-2 font-bold">Status</th>
                                    <th class="py-2 font-bold text-right">Amount</th>
                                    <th class="py-2 font-bold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($invoice->transactions as $txn)
                                <tr>
                                    <td class="py-3 text-slate-600">{{ $txn->created_at->format('M j, Y H:i') }}</td>
                                    <td class="py-3 text-slate-900 font-medium">{{ ucwords(str_replace('_', ' ', $txn->gateway)) }}</td>
                                    <td class="py-3 text-slate-500 text-xs font-mono">{{ $txn->transaction_id }}</td>
                                    <td class="py-3">
                                        <span class="inline-flex rounded-md px-2 py-1 text-xs font-bold uppercase tracking-wide {{ $txn->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                            {{ str_replace('_', ' ', $txn->provider_status ?: $txn->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-emerald-600 font-bold text-right">{{ \App\Helpers\CurrencyHelper::format($txn->amount) }}</td>
                                    <td class="py-3 text-right">
                                        @if($txn->gateway === 'bank_transfer' && $txn->status === 'pending')
                                            <form action="{{ route('admin.invoices.payments.reconcile', [$invoice, $txn]) }}" method="POST" class="space-y-2">
                                                @csrf
                                                <label class="sr-only" for="reconcile-notes-{{ $txn->id }}">Reconciliation notes</label>
                                                <input id="reconcile-notes-{{ $txn->id }}" name="notes" type="text" class="w-full max-w-52 rounded-lg border-slate-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Statement reference">
                                                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800">Reconcile</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-slate-500 text-sm text-center">No transactions recorded for this invoice.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right Column: Actions & Controls -->
            <div class="space-y-6 print:hidden">
                <!-- Status Control -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Manage Status</h3>
                    <form action="{{ route('admin.invoices.update', $invoice) }}" method="POST">
                        @csrf @method('PUT')
                        <label class="sr-only" for="invoice-status">Invoice status</label>
                        <select id="invoice-status" name="status" class="w-full mb-4 rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm font-medium text-slate-700">
                            <option value="draft" {{ $invoice->status == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="unpaid" {{ $invoice->status == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="paid" {{ $invoice->status == 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="refunded" {{ $invoice->status == 'refunded' ? 'selected' : '' }}>Refunded</option>
                            <option value="cancelled" {{ $invoice->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition-colors text-sm">Update Status</button>
                    </form>
                </div>

                <!-- Add Payment -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Add Manual Payment</h3>
                    @php
                        $bankDetails = \App\Models\Setting::where('key', 'bank_details')->value('value') ?? 'No bank details provided.';
                    @endphp
                    <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                        <p class="mb-1 font-bold text-slate-800">Bank transfer instructions</p>
                        {!! nl2br(e($bankDetails)) !!}
                    </div>
                    @if ($errors->has('payment') || $errors->has('amount') || $errors->has('gateway') || $errors->has('transaction_id') || $errors->has('notes'))
                        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                            {{ $errors->first('payment') ?: $errors->first('amount') ?: $errors->first('gateway') ?: $errors->first('transaction_id') ?: $errors->first('notes') }}
                        </div>
                    @endif
                    <form action="{{ route('admin.invoices.payments.store', $invoice) }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="manual-payment-amount" class="block text-xs font-bold text-slate-500 mb-1">Amount</label>
                                <input id="manual-payment-amount" type="number" step="0.01" name="amount" value="{{ old('amount', $invoice->balance_due) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                            </div>
                            <div>
                                <label for="manual-payment-gateway" class="block text-xs font-bold text-slate-500 mb-1">Gateway</label>
                                <select id="manual-payment-gateway" name="gateway" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                                    <option value="bank_transfer" {{ old('gateway') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                    <option value="cash" {{ old('gateway') === 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="manual_stripe" {{ old('gateway') === 'manual_stripe' ? 'selected' : '' }}>Stripe (Manual)</option>
                                </select>
                            </div>
                            <div>
                                <label for="manual-payment-transaction-id" class="block text-xs font-bold text-slate-500 mb-1">Transaction ID</label>
                                <input id="manual-payment-transaction-id" type="text" name="transaction_id" value="{{ old('transaction_id') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                            </div>
                            <div>
                                <label for="manual-payment-notes" class="block text-xs font-bold text-slate-500 mb-1">Receipt / Reconciliation Notes</label>
                                <textarea id="manual-payment-notes" name="notes" rows="3" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">{{ old('notes') }}</textarea>
                            </div>
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition-colors text-sm">Record Payment</button>
                        </div>
                    </form>
                </div>

                <!-- Accounting Adjustments -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Accounting Adjustment</h3>
                    @if ($errors->has('adjustment'))
                        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ $errors->first('adjustment') }}</div>
                    @endif
                    <form action="{{ route('admin.invoices.adjustments.store', $invoice) }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="adjustment-amount" class="block text-xs font-bold text-slate-500 mb-1">Amount</label>
                                <input id="adjustment-amount" type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                            </div>
                            <div>
                                <label for="adjustment-tax" class="block text-xs font-bold text-slate-500 mb-1">Tax</label>
                                <input id="adjustment-tax" type="number" step="0.01" name="tax" value="{{ old('tax', 0) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                            </div>
                            <div>
                                <label for="adjustment-reason" class="block text-xs font-bold text-slate-500 mb-1">Reason</label>
                                <textarea id="adjustment-reason" name="reason" rows="3" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>{{ old('reason') }}</textarea>
                            </div>
                            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition-colors text-sm">Record Adjustment</button>
                        </div>
                    </form>
                </div>

                <!-- Void / Credit -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Void or Credit</h3>
                    @if ($errors->has('void') || $errors->has('credit_note'))
                        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ $errors->first('void') ?: $errors->first('credit_note') }}</div>
                    @endif
                    <form action="{{ route('admin.invoices.void', $invoice) }}" method="POST" class="mb-5">
                        @csrf
                        <label for="void-reason" class="block text-xs font-bold text-slate-500 mb-1">Void Reason</label>
                        <textarea id="void-reason" name="reason" rows="3" class="w-full mb-3 rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>{{ old('reason') }}</textarea>
                        <button type="submit" class="w-full bg-rose-600 hover:bg-rose-500 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition-colors text-sm">Void Invoice</button>
                    </form>
                    <form action="{{ route('admin.invoices.credit-notes.store', $invoice) }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="credit-note-amount" class="block text-xs font-bold text-slate-500 mb-1">Credit Amount</label>
                                <input id="credit-note-amount" type="number" step="0.01" name="amount" value="{{ old('amount', $invoice->total) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                            </div>
                            <div>
                                <label for="credit-note-reason" class="block text-xs font-bold text-slate-500 mb-1">Credit Reason</label>
                                <textarea id="credit-note-reason" name="reason" rows="3" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>{{ old('reason') }}</textarea>
                            </div>
                            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-500 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition-colors text-sm">Record Credit Note</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    @if(request()->has('print'))
        <div data-print-on-load class="hidden" aria-hidden="true"></div>
    @endif
</x-app-layout>
