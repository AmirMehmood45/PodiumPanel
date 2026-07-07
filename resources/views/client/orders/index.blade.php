<x-app-layout>
    <x-slot name="header">Orders</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white border border-slate-200 shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Order</th>
                            <th class="px-6 py-3">Product</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 font-semibold text-sky-700">
                                    <a href="{{ route('client.orders.show', $order) }}">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-6 py-4">{{ $order->product?->name ?? 'Unknown' }}</td>
                                <td class="px-6 py-4">{{ str_replace('_', ' ', $order->status) }}</td>
                                <td class="px-6 py-4 text-right">{{ number_format((float) $order->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-slate-500">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-200">{{ $orders->links() }}</div>
        </div>
    </div>
</x-app-layout>
