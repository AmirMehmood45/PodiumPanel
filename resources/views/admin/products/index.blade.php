<x-app-layout>
    <x-slot name="header">
        Manage Products
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-8">
        
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-900">Product Catalog</h2>
                <a href="{{ route('admin.products.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors">Add Product</a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 font-bold">Name</th>
                            <th class="px-6 py-4 font-bold">Type</th>
                            <th class="px-6 py-4 font-bold">Status</th>
                            <th class="px-6 py-4 font-bold">Pricing Setup</th>
                            <th class="px-6 py-4 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 font-bold text-slate-900">
                                {{ $product->name }}
                                <div class="text-xs font-normal text-slate-500">{{ Str::limit($product->description, 50) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">{{ ucfirst($product->type) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                @if($product->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span>
                                @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($product->pricing_type === 'free')
                                    <span class="font-bold text-slate-500">Free</span>
                                @else
                                    <div class="font-bold text-slate-900">
                                        {{ ucfirst($product->pricing_type) }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        @php $pricing = $product->pricings->first(); @endphp
                                        @if($pricing)
                                            @if($pricing->monthly) Monthly: {{ \App\Helpers\CurrencyHelper::format($pricing->monthly) }}<br> @endif
                                            @if($pricing->annually) Annually: {{ \App\Helpers\CurrencyHelper::format($pricing->annually) }} @endif
                                        @else
                                            No Pricing Configured
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-indigo-600 hover:text-indigo-700 text-xs font-bold uppercase tracking-wider">Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline" data-confirm="Are you sure you want to delete this product?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-bold uppercase tracking-wider">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No products configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($products->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
