<x-app-layout>
    <x-slot name="header">Order {{ $order->order_number }}</x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white border border-slate-200 shadow-sm p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div>
                <div class="text-slate-500">Status</div>
                <div class="font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($order->status)) }}</div>
            </div>
            <div>
                <div class="text-slate-500">Product</div>
                <div class="font-semibold text-slate-900">{{ $order->product?->name ?? 'Unknown' }}</div>
            </div>
            <div>
                <div class="text-slate-500">Domain</div>
                <div class="font-semibold text-slate-900">{{ $order->domain ?: 'None' }}</div>
            </div>
            <div>
                <div class="text-slate-500">Total</div>
                <div class="font-semibold text-slate-900">{{ number_format((float) $order->total_amount, 2) }}</div>
            </div>
            <div>
                <div class="text-slate-500">Invoice</div>
                @if($order->invoice)
                    <a class="font-semibold text-sky-700" href="{{ route('client.invoices.show', $order->invoice) }}">{{ $order->invoice->invoice_number }}</a>
                @else
                    <div class="text-slate-600">None</div>
                @endif
            </div>
            <div>
                <div class="text-slate-500">Service</div>
                @if($order->service)
                    <a class="font-semibold text-sky-700" href="{{ route('client.services.show', $order->service) }}">Service #{{ $order->service->id }}</a>
                @else
                    <div class="text-slate-600">None</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
