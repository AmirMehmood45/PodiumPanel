<x-app-layout>
<div class="max-w-5xl mx-auto space-y-8 pb-12">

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

    <!-- Payment Status / Back Buttons -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 print:hidden">
        <a href="{{ route('client.invoices.index') }}" class="text-indigo-600 hover:text-indigo-700 font-medium flex items-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Invoices
        </a>
        <div class="flex items-center gap-4">
            <a href="{{ route('client.invoices.print', $invoice) }}" target="_blank" class="px-4 py-2 bg-white text-slate-700 border border-slate-300 rounded-lg text-sm font-medium shadow-sm hover:bg-slate-50 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Download / Print PDF
            </a>
            @if($invoice->status === 'paid')
                <span class="px-4 py-2 bg-emerald-100 text-emerald-700 rounded-lg text-sm font-bold tracking-wide uppercase flex items-center gap-2 border border-emerald-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Paid
                </span>
            @elseif($invoice->status === 'cancelled')
                <span class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-sm font-bold tracking-wide uppercase border border-slate-200">Cancelled</span>
            @else
                <span class="px-4 py-2 bg-rose-100 text-rose-700 rounded-lg text-sm font-bold tracking-wide uppercase border border-rose-200">Unpaid</span>
            @endif
        </div>
    </div>

    <!-- The Invoice Document -->
    <div class="bg-white rounded-none sm:rounded-xl shadow-xl border border-slate-200 overflow-hidden relative">
        @php
            $companyName = \App\Models\Setting::where('key', 'company_name')->value('value') ?? config('app.name', '');
            $companyAddress = \App\Models\Setting::where('key', 'company_address')->value('value') ?? '';
            $companyVat = \App\Models\Setting::where('key', 'company_vat')->value('value');
            $companyLogo = \App\Models\Setting::where('key', 'company_logo')->value('value');
            $invoiceHeader = \App\Models\Setting::where('key', 'invoice_header')->value('value') ?? 'Tax Invoice';
            $invoiceFooter = \App\Models\Setting::where('key', 'invoice_footer')->value('value') ?? '';
        @endphp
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
                        <p class="text-[11px] font-bold text-amber-500 tracking-[0.2em] uppercase mt-1 text-right">Webhosting</p>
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
                        {{ $invoice->client->address ?? 'No Address Provided' }}<br>
                        {{ $invoice->client->city ?? 'City' }}, {{ $invoice->client->state ?? 'State' }} {{ $invoice->client->zip ?? 'ZIP' }}<br>
                        {{ $invoice->client->country ?? 'Country' }}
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
                        <tr class="bg-slate-100 border border-slate-200">
                            <th class="py-3 px-5 text-sm font-bold text-slate-900 w-3/4">Description</th>
                            <th class="py-3 px-5 text-sm font-bold text-slate-900 w-1/4 border-l border-slate-200 text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody class="border border-slate-200 text-slate-800">
                        @foreach($invoice->items as $index => $item)
                        <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' }} border-b border-slate-200 hover:bg-slate-50 transition-colors">
                            <td class="py-4 px-5 text-sm leading-relaxed">{!! nl2br(e($item->description)) !!}</td>
                            <td class="py-4 px-5 text-sm font-medium border-l border-slate-200 text-center align-middle">{{ \App\Helpers\CurrencyHelper::format($item->amount) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="flex justify-end mb-16">
                <table class="w-full sm:w-[50%] text-sm text-slate-800 border-collapse border border-slate-200">
                    <tbody>
                        <tr class="bg-slate-50">
                            <td class="py-2.5 px-5 text-right font-bold w-[65%] border-b border-slate-200">Sub Total</td>
                            <td class="py-2.5 px-5 text-center font-medium border-l border-b border-slate-200 w-[35%]">{{ \App\Helpers\CurrencyHelper::format($invoice->subtotal) }}</td>
                        </tr>
                        @if($invoice->tax > 0)
                        <tr class="bg-slate-100">
                            <td class="py-2.5 px-5 text-right font-bold border-b border-slate-200">Tax ({{ $invoice->tax_rate ?? 19.00 }}% MwSt.)</td>
                            <td class="py-2.5 px-5 text-center font-medium border-l border-b border-slate-200">{{ \App\Helpers\CurrencyHelper::format($invoice->tax) }}</td>
                        </tr>
                        @endif
                        <tr class="bg-slate-200">
                            <td class="py-3.5 px-5 text-right font-black text-slate-900 text-base">Total</td>
                            <td class="py-3.5 px-5 text-center font-black text-slate-900 text-base border-l border-slate-300">{{ \App\Helpers\CurrencyHelper::format($invoice->total) }}</td>
                        </tr>
                        @if($invoice->paid_amount > 0)
                        <tr class="bg-emerald-50">
                            <td class="py-2.5 px-5 text-right font-bold text-emerald-700 border-t border-slate-200">Payments Received</td>
                            <td class="py-2.5 px-5 text-center font-bold text-emerald-700 border-l border-t border-slate-200">{{ \App\Helpers\CurrencyHelper::format($invoice->paid_amount) }}</td>
                        </tr>
                        <tr class="bg-amber-50">
                            <td class="py-2.5 px-5 text-right font-black text-amber-800 border-t border-slate-200">Balance Due</td>
                            <td class="py-2.5 px-5 text-center font-black text-amber-800 border-l border-t border-slate-200">{{ \App\Helpers\CurrencyHelper::format($invoice->balance_due) }}</td>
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

    <!-- Payment Actions -->
    @if($invoice->status === 'unpaid')
    <div class="bg-white rounded-xl p-8 sm:p-10 border border-slate-200 text-center space-y-6 shadow-sm print:hidden mt-8">
        <h3 class="text-xl font-bold text-slate-900">Payment Required</h3>
        <p class="text-slate-500 max-w-lg mx-auto">Please choose a payment method below to settle the remaining {{ \App\Helpers\CurrencyHelper::format($invoice->balance_due) }} balance. Payments are processed securely.</p>
        @if(isset($paymentMethods) && $paymentMethods->isNotEmpty())
        <div class="max-w-xl mx-auto text-left border border-slate-200 rounded-lg divide-y divide-slate-100 overflow-hidden">
            @foreach($paymentMethods as $method)
            <form action="{{ route('client.invoices.pay', $invoice) }}" method="POST" class="p-4 flex items-center justify-between gap-4 bg-white">
                @csrf
                <input type="hidden" name="gateway" value="{{ $method->gateway }}">
                <input type="hidden" name="payment_method_id" value="{{ $method->id }}">
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ strtoupper($method->gateway) }} {{ $method->card_type ? ucfirst($method->card_type) : 'Payment Method' }}{{ $method->last4 ? ' ending ' . $method->last4 : '' }}</div>
                    @if($method->exp_month && $method->exp_year)
                        <div class="text-xs text-slate-500">Expires {{ $method->exp_month }}/{{ $method->exp_year }}</div>
                    @endif
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-700 text-white rounded-lg text-sm font-bold transition-colors">
                    Use Saved
                </button>
            </form>
            @endforeach
        </div>
        @endif
        <div class="flex flex-col sm:flex-row justify-center gap-4">
            <form action="{{ route('client.invoices.pay', $invoice) }}" method="POST">
                @csrf
                <input type="hidden" name="gateway" value="stripe">
                <button type="submit" class="w-full sm:w-auto px-8 py-4 bg-[#635BFF] hover:bg-[#4B45C6] text-white rounded-xl font-bold transition-colors flex items-center justify-center gap-3 shadow-md hover:shadow-lg">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1.5 15.5v-3H9v-2h1.5v-1c0-1.66 1.34-3 3-3H16v2h-2c-.55 0-1 .45-1 1v1h3v2h-3v3h-2z"/></svg>
                    Pay with Stripe
                </button>
            </form>
            <form action="{{ route('client.invoices.pay', $invoice) }}" method="POST">
                @csrf
                <input type="hidden" name="gateway" value="paypal">
                <button type="submit" class="w-full sm:w-auto px-8 py-4 bg-[#00457C] hover:bg-[#003665] text-white rounded-xl font-bold transition-colors flex items-center justify-center gap-3 shadow-md hover:shadow-lg">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor"><path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106z"/></svg>
                    Pay with PayPal
                </button>
            </form>
        </div>
    </div>
    @endif

</div>
</x-app-layout>
