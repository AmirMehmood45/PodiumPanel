<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductAddon;
use Illuminate\Http\Request;

class ProductAddonController extends Controller
{
    public function index()
    {
        $addons = ProductAddon::withCount('products')->latest()->paginate(15);

        return view('admin.product-addons.index', compact('addons'));
    }

    public function store(Request $request)
    {
        ProductAddon::create($this->validated($request));

        return back()->with('status', 'Product addon created successfully.');
    }

    public function update(Request $request, ProductAddon $productAddon)
    {
        $productAddon->update($this->validated($request));

        return back()->with('status', 'Product addon updated successfully.');
    }

    public function destroy(ProductAddon $productAddon)
    {
        $productAddon->delete();

        return back()->with('status', 'Product addon deleted successfully.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'pricing_monthly' => ['nullable', 'numeric', 'min:0'],
            'pricing_annually' => ['nullable', 'numeric', 'min:0'],
            'setup_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['pricing_monthly'] = $validated['pricing_monthly'] ?? 0;
        $validated['pricing_annually'] = $validated['pricing_annually'] ?? 0;
        $validated['setup_fee'] = $validated['setup_fee'] ?? 0;

        return $validated;
    }
}
