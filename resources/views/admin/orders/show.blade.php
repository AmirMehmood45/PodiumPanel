<x-app-layout>
    <x-slot name="header">Order {{ $order->order_number }}</x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if(session('status'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded border border-emerald-100 font-medium">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 text-rose-700 p-4 rounded border border-rose-100 font-medium">{{ $errors->first() }}</div>
        @endif

        <div class="bg-white border border-slate-200 shadow-sm">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <div class="text-sm text-slate-500">Status</div>
                    <div class="text-lg font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($order->status)) }}</div>
                </div>
                <div class="flex gap-2">
                    @if($order->canBeApproved())
                        <form method="POST" action="{{ route('admin.orders.approve', $order) }}" data-confirm="Approve this order and continue its billing/provisioning lifecycle?">
                            @csrf
                            <button type="submit" class="rounded bg-emerald-600 text-white text-sm font-semibold px-4 py-2">Approve</button>
                        </form>
                    @endif
                    @if($order->canBeCancelled())
                        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Cancel this order? Linked pending invoice and service records may be cancelled.">
                            @csrf
                            <button type="submit" class="rounded bg-rose-600 text-white text-sm font-semibold px-4 py-2">Cancel</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div>
                    <div class="text-slate-500">Client</div>
                    @if($order->user)
                        <a class="font-semibold text-sky-700" href="{{ route('admin.clients.show', $order->user) }}">{{ $order->user->name }}</a>
                    @else
                        <div class="font-semibold text-slate-900">Unknown</div>
                    @endif
                    <div class="text-slate-600">{{ $order->user?->email }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Product</div>
                    @if($order->product)
                        <a class="font-semibold text-sky-700" href="{{ route('admin.products.edit', $order->product) }}">{{ $order->product->name }}</a>
                    @else
                        <div class="font-semibold text-slate-900">Unknown</div>
                    @endif
                    <div class="text-slate-600">{{ $order->billing_cycle ?: 'n/a' }}</div>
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
                        <a class="font-semibold text-sky-700" href="{{ route('admin.invoices.show', $order->invoice) }}">{{ $order->invoice->invoice_number }}</a>
                    @else
                        <div class="text-slate-600">None</div>
                    @endif
                </div>
                <div>
                    <div class="text-slate-500">Service</div>
                    @if($order->service)
                        <a class="font-semibold text-sky-700" href="{{ route('admin.services.show', $order->service) }}">Service #{{ $order->service->id }}</a>
                    @else
                        <div class="text-slate-600">None</div>
                    @endif
                </div>
                @if($order->fraud_reason)
                    <div class="md:col-span-2 bg-amber-50 border border-amber-100 rounded p-4 text-amber-800">
                        <div class="font-semibold">Fraud review reason</div>
                        <div>{{ $order->fraud_reason }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
