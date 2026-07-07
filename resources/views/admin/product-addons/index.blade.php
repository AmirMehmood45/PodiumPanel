<x-app-layout>
    <x-slot name="header">Product Addons</x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        @if(session('status'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded border border-emerald-100 font-medium">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 text-rose-700 p-4 rounded border border-rose-100 font-medium">{{ $errors->first() }}</div>
        @endif

        <div class="bg-white border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Create Addon</h2>
            <form method="POST" action="{{ route('admin.product-addons.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                @csrf
                <input type="text" name="name" placeholder="Addon name" class="rounded-md border-slate-300 text-sm" required>
                <input type="number" step="0.01" min="0" name="pricing_monthly" placeholder="Monthly" class="rounded-md border-slate-300 text-sm">
                <input type="number" step="0.01" min="0" name="pricing_annually" placeholder="Annually" class="rounded-md border-slate-300 text-sm">
                <input type="number" step="0.01" min="0" name="setup_fee" placeholder="Setup fee" class="rounded-md border-slate-300 text-sm">
                <button type="submit" class="rounded bg-indigo-600 text-white text-sm font-semibold px-4 py-2">Create</button>
                <textarea name="description" rows="2" placeholder="Description" class="md:col-span-5 rounded-md border-slate-300 text-sm"></textarea>
            </form>
        </div>

        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-6 py-3">Addon</th>
                        <th class="px-6 py-3">Pricing</th>
                        <th class="px-6 py-3">Products</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($addons as $addon)
                        <tr>
                            <td class="px-6 py-4">
                                <form id="addon-{{ $addon->id }}" method="POST" action="{{ route('admin.product-addons.update', $addon) }}" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $addon->name }}" class="w-full rounded-md border-slate-300 text-sm font-semibold" required>
                                    <textarea name="description" rows="2" class="w-full rounded-md border-slate-300 text-sm">{{ $addon->description }}</textarea>
                                </form>
                            </td>
                            <td class="px-6 py-4">
                                <div class="grid grid-cols-1 gap-2">
                                    <input form="addon-{{ $addon->id }}" type="number" step="0.01" min="0" name="pricing_monthly" value="{{ $addon->pricing_monthly }}" class="rounded-md border-slate-300 text-sm" aria-label="Monthly price">
                                    <input form="addon-{{ $addon->id }}" type="number" step="0.01" min="0" name="pricing_annually" value="{{ $addon->pricing_annually }}" class="rounded-md border-slate-300 text-sm" aria-label="Annual price">
                                    <input form="addon-{{ $addon->id }}" type="number" step="0.01" min="0" name="setup_fee" value="{{ $addon->setup_fee }}" class="rounded-md border-slate-300 text-sm" aria-label="Setup fee">
                                </div>
                            </td>
                            <td class="px-6 py-4">{{ $addon->products_count }}</td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <button form="addon-{{ $addon->id }}" type="submit" class="text-indigo-600 text-xs font-bold uppercase">Save</button>
                                <form method="POST" action="{{ route('admin.product-addons.destroy', $addon) }}" class="inline" data-confirm="Delete this addon?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 text-xs font-bold uppercase">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-slate-500">No addons configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4 border-t border-slate-200">{{ $addons->links() }}</div>
        </div>
    </div>
</x-app-layout>
