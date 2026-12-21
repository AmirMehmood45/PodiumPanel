<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #333; margin: 0; padding: 20px; font-size: 14px; }
        .header { width: 100%; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 20px; }
        .header td { vertical-align: top; }
        .logo { max-width: 250px; max-height: 80px; object-fit: contain; }
        .company-details { text-align: right; font-size: 12px; color: #666; }
        .invoice-title { font-size: 28px; font-weight: bold; margin: 0 0 5px 0; color: #111; }
        .details-table { width: 100%; margin-bottom: 30px; }
        .details-table td { vertical-align: top; width: 50%; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .items-table th { background: #f8f9fa; text-align: left; padding: 10px; border-bottom: 2px solid #ddd; font-size: 12px; text-transform: uppercase; }
        .items-table td { padding: 12px 10px; border-bottom: 1px solid #eee; }
        .totals-table { width: 40%; float: right; border-collapse: collapse; }
        .totals-table td { padding: 8px 10px; }
        .totals-table .total-row { font-weight: bold; font-size: 16px; border-top: 2px solid #ddd; }
        .status { display: inline-block; padding: 5px 10px; border-radius: 4px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-unpaid { background: #ffe4e6; color: #9f1239; }
        .status-cancelled { background: #f3f4f6; color: #374151; }
        .footer { clear: both; margin-top: 50px; text-align: center; color: #888; font-size: 12px; border-top: 1px solid #eee; padding-top: 20px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1 class="invoice-title">INVOICE</h1>
                <p style="margin: 0;">#{{ $invoice->invoice_number }}</p>
                <div style="margin-top: 10px;">
                    <span class="status status-{{ strtolower($invoice->status) }}">{{ $invoice->status }}</span>
                </div>
            </td>
            <td class="company-details">
                <strong>{{ \App\Models\Setting::where('key', 'company_name')->value('value') ?: 'My Company' }}</strong><br>
                {{ \App\Models\Setting::where('key', 'company_email')->value('value') ?: 'admin@example.com' }}
            </td>
        </tr>
    </table>

    <table class="details-table">
        <tr>
            <td>
                <h3 style="margin-top: 0; color: #666; font-size: 12px; text-transform: uppercase;">Billed To:</h3>
                <strong>{{ $invoice->user->name }}</strong><br>
                {{ $invoice->user->email }}<br>
                @if($invoice->user->address) {{ $invoice->user->address }}<br> @endif
                @if($invoice->user->city) {{ $invoice->user->city }}, {{ $invoice->user->country }} @endif
            </td>
            <td style="text-align: right;">
                <p><strong>Invoice Date:</strong> {{ $invoice->created_at->format('M d, Y') }}</p>
                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}</p>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Description</th>
                <th style="text-align: center;">Qty</th>
                <th style="text-align: right;">Unit Price</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td style="text-align: center;">{{ $item->quantity }}</td>
                <td style="text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
                <td style="text-align: right;">{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td>Subtotal:</td>
            <td style="text-align: right;">{{ strtoupper($invoice->currency) }} {{ number_format($invoice->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td>Tax ({{ $invoice->tax_rate }}%):</td>
            <td style="text-align: right;">{{ strtoupper($invoice->currency) }} {{ number_format($invoice->tax, 2) }}</td>
        </tr>
        <tr class="total-row">
            <td>Total:</td>
            <td style="text-align: right;">{{ strtoupper($invoice->currency) }} {{ number_format($invoice->total, 2) }}</td>
        </tr>
    </table>

    <div class="footer">
        Thank you for your business.
    </div>
</body>
</html>
