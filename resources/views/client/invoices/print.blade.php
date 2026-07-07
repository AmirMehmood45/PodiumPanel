<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $invoice->id }}</title>
    @vite(['resources/js/app.js'])
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; margin: 0; padding: 0; background: #fff; }
        .invoice-box { max-width: 800px; margin: auto; padding: 50px; font-size: 14px; line-height: 24px; color: #333; position: relative; }
        
        .header { border-bottom: 3px solid #111827; padding-bottom: 20px; margin-bottom: 30px; text-align: right; }
        .header h2 { font-size: 28px; font-weight: 900; margin: 0; color: #111827; }
        .header p { font-size: 10px; font-weight: bold; color: #f59e0b; letter-spacing: 2px; text-transform: uppercase; margin: 5px 0 0 0; }
        
        .address-row { width: 100%; margin-bottom: 40px; border-collapse: collapse; }
        .address-row td { vertical-align: top; }
        
        .company-address { font-size: 11px; color: #64748b; text-decoration: underline; margin-bottom: 15px; }
        .client-address { font-size: 16px; font-weight: bold; line-height: 1.5; color: #111827; }
        
        .invoice-details { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
        .invoice-details td { padding: 3px 0; }
        .invoice-details td.label { color: #64748b; padding-right: 20px; }
        .invoice-details td.value { font-weight: bold; color: #111827; }
        
        .title-area { margin-bottom: 30px; }
        .title-area h1 { font-size: 24px; font-weight: normal; margin: 0 0 15px 0; border-left: 30px solid #111827; padding-left: 15px; }
        .title-area p { margin: 0 0 10px 0; color: #475569; }
        
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; border: 1px solid #e2e8f0; }
        .items-table th { background: #f1f5f9; padding: 12px 15px; text-align: left; font-size: 13px; color: #111827; border: 1px solid #e2e8f0; border-bottom-width: 2px; }
        .items-table th.right { text-align: center; border-left: 1px solid #e2e8f0; }
        .items-table td { padding: 15px; border-bottom: 1px solid #e2e8f0; }
        .items-table td.right { text-align: center; border-left: 1px solid #e2e8f0; font-weight: 500; }
        .items-table tr:nth-child(even) { background: #f8fafc; }
        
        .totals-container { width: 100%; text-align: right; margin-bottom: 50px; }
        .totals-table { width: 50%; float: right; border-collapse: collapse; border: 1px solid #e2e8f0; font-size: 13px; }
        .totals-table td { padding: 10px 15px; border-bottom: 1px solid #e2e8f0; }
        .totals-table td.label { font-weight: bold; background: #f8fafc; text-align: right; width: 65%; }
        .totals-table td.value { text-align: center; border-left: 1px solid #e2e8f0; width: 35%; }
        .totals-table tr.total-row td { background: #e2e8f0; font-size: 15px; font-weight: 900; padding: 15px; }
        .totals-table tr.total-row td.value { border-left: 1px solid #cbd5e1; }
        .clearfix { clear: both; }
        
        .footer { margin-top: 80px; padding-top: 30px; border-top: 1px solid #e2e8f0; width: 100%; border-collapse: collapse; font-size: 10px; color: #64748b; line-height: 1.6; }
        .footer td { vertical-align: top; width: 33.33%; padding-right: 20px; }
        .footer h4 { margin: 0 0 5px 0; color: #111827; font-size: 11px; }
        .footer p { margin: 0; }
        .page-num { text-align: right; margin-top: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div data-print-on-load class="hidden" aria-hidden="true"></div>
    <div class="invoice-box">
        @php
            $companyName = \App\Models\Setting::where('key', 'company_name')->value('value') ?? config('app.name', '');
            $companyAddress = \App\Models\Setting::where('key', 'company_address')->value('value') ?? '';
            $companyVat = \App\Models\Setting::where('key', 'company_vat')->value('value');
            $companyLogo = \App\Models\Setting::where('key', 'company_logo')->value('value');
            $invoiceHeader = \App\Models\Setting::where('key', 'invoice_header')->value('value') ?? 'Tax Invoice';
            $invoiceFooter = \App\Models\Setting::where('key', 'invoice_footer')->value('value') ?? '';
        @endphp

        <div class="header" style="display: flex; justify-content: space-between; align-items: flex-start; text-align: left;">
            <div style="flex-grow: 1;">
                <h2>{{ $invoiceHeader ?? 'Invoice' }}</h2>
                <p style="color: #64748b; font-size: 14px; letter-spacing: normal;">#{{ $invoice->invoice_number ?? $invoice->id }}</p>
            </div>
            <div style="text-align: right;">
                @if($companyLogo)
                    <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="{{ $companyName }}" style="max-height: 60px;">
                @else
                    <h2 style="font-size: 24px; margin: 0; color: #111827;">{{ $companyName }}</h2>
                    <p style="font-size: 10px; font-weight: bold; color: #f59e0b; letter-spacing: 2px; text-transform: uppercase; margin: 5px 0 0 0;">Webhosting</p>
                @endif
            </div>
            <div style="clear: both;"></div>
        </div>
        
        <table class="address-row">
            <tr>
                <td style="width: 60%;">
                    <div class="company-address">{{ config('app.name', 'HostBilling') }} - 123 Hosting Lane - Server City, CA 90210</div>
                    <div class="client-address">
                        {{ $invoice->client->first_name ?? $invoice->user->name }} {{ $invoice->client->last_name ?? '' }}<br>
                        {{ $invoice->client->address ?? 'No Address Provided' }}<br>
                        {{ $invoice->client->city ?? 'City' }}, {{ $invoice->client->state ?? 'State' }} {{ $invoice->client->zip ?? 'ZIP' }}<br>
                        {{ $invoice->client->country ?? 'Country' }}
                    </div>
                </td>
                <td style="width: 40%;">
                    <table class="invoice-details">
                        <tr><td class="label">Invoice Date:</td><td class="value">{{ $invoice->created_at->format('d.m.Y') }}</td></tr>
                        <tr><td class="label">Due Date:</td><td class="value">{{ \Carbon\Carbon::parse($invoice->due_date)->format('d.m.Y') }}</td></tr>
                        <tr><td class="label">Client Number:</td><td class="value">{{ $invoice->user_id }}</td></tr>
                        <tr><td class="label" style="padding-top:10px;">Invoice #</td><td class="value" style="font-size:16px; padding-top:10px;">{{ $invoice->id }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
        
        <div class="title-area">
            <h1>Invoice</h1>
            <p style="font-weight: bold; color: #111827;">Dear {{ $invoice->client->first_name ?? $invoice->user->name }} {{ $invoice->client->last_name ?? '' }},</p>
            <p>we would like to thank you for your trust in our services and hereby allow us to charge you for the following positions:</p>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="right" style="width: 25%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                <tr>
                    <td>{!! nl2br(e($item->description)) !!}</td>
                    <td class="right">{{ \App\Helpers\CurrencyHelper::format($item->amount) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="totals-container">
            <table class="totals-table">
                <tr>
                    <td class="label">Sub Total</td>
                    <td class="value">{{ \App\Helpers\CurrencyHelper::format($invoice->subtotal) }}</td>
                </tr>
                @if($invoice->tax > 0)
                <tr>
                    <td class="label">Tax ({{ $invoice->tax_rate ?? 19.00 }}% MwSt.)</td>
                    <td class="value">{{ \App\Helpers\CurrencyHelper::format($invoice->tax) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td class="label">Total</td>
                    <td class="value">{{ \App\Helpers\CurrencyHelper::format($invoice->total) }}</td>
                </tr>
            </table>
            <div class="clearfix"></div>
        </div>
        
        <table class="footer">
            <tr>
                <td>
                    <h4>Company</h4>
                    <p>{{ $companyName }}</p>
                    <p>{{ $companyAddress }}</p>
                    @if($companyVat) <p>UST - IdNr.: {{ $companyVat }}</p> @endif
                </td>
                <td>
                    <h4>Bank details</h4>
                    <p>Musterbank</p>
                    <p>IBAN: DE20 1234 5678 9012 3456 78</p>
                    <p>BIC: BANKXXX</p>
                    <p>PayPal: billing@{{ request()->getHost() }}</p>
                </td>
                <td style="position: relative;">
                    <h4>Contact</h4>
                    <p>Telefon: +49 123 456789</p>
                    <p>Telefax: +49 123 456789</p>
                    <p>Web: https://{{ request()->getHost() }}</p>
                    <p>E-Mail: support@{{ request()->getHost() }}</p>
                    <div class="page-num">Invoice {{ $invoice->id }} Page 1 / 1</div>
                </td>
            </tr>
        </table>
        
    </div>
</body>
</html>
