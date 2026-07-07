<x-app-layout>
    <x-slot name="header">Orders</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if(session('status'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded border border-emerald-100 font-medium">{{ session('status') }}</div>
        @endif

        <div class="bg-white border border-slate-200 shadow-sm">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order, client, or domain" class="md:col-span-2 rounded-md border-slate-300 text-sm">
                    <select name="status" class="rounded-md border-slate-300 text-sm">
                        <option value="">All statuses</option>
                        @foreach(['pending_review', 'pending_payment', 'pending_setup', 'active', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded bg-slate-900 text-white text-sm font-semibold px-4 py-2">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-white text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Order</th>
                            <th class="px-6 py-3">Client</th>
                            <th class="px-6 py-3">Product</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 font-semibold text-sky-700">
                                    <a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                    <div class="text-xs text-slate-500 font-normal">{{ optional($order->created_at)->format('Y-m-d H:i') }}</div>
                                </td>
                                <td class="px-6 py-4">{{ $order->user?->name ?? 'Unknown' }}</td>
                                <td class="px-6 py-4">{{ $order->product?->name ?? 'Unknown' }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-2 py-1 rounded bg-slate-100 text-slate-700 text-xs font-semibold">{{ str_replace('_', ' ', $order->status) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">{{ number_format((float) $order->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-slate-500">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-200">{{ $orders->links() }}</div>
        </div>
    </div>
</x-app-layout>
