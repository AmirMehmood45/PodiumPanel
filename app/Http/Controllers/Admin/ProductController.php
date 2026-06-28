<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductPricing;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('pricings')->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $whmPackages = [];
        $server = \App\Models\Server::where('status', 'active')->first();
        if ($server) {
            $whmService = app(\App\Services\WhmProvisioningService::class);
            $packages = $whmService->listPackages($server);
            foreach ($packages as $pkg) {
                $whmPackages[] = $pkg['name'];
            }
        }
        return view('admin.products.create', compact('whmPackages'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:hosting,domain,addon',
            'whm_package' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'pricing_type' => 'required|in:free,one-time,recurring',
            'require_domain' => 'boolean',
            'auto_setup' => 'required|in:payment,manual,accept',
            'is_active' => 'boolean',
            
            // Pricing validations
            'currency_code' => 'required|string|size:3',
            'setup_fee' => 'nullable|numeric|min:0',
            'monthly' => 'nullable|numeric|min:0',
            'quarterly' => 'nullable|numeric|min:0',
            'semi_annually' => 'nullable|numeric|min:0',
            'annually' => 'nullable|numeric|min:0',
            'biennially' => 'nullable|numeric|min:0',
            'triennially' => 'nullable|numeric|min:0',
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'whm_package' => $validated['whm_package'],
            'description' => $validated['description'],
            'pricing_type' => $validated['pricing_type'],
            'require_domain' => $request->has('require_domain'),
            'auto_setup' => $validated['auto_setup'],
            'is_active' => $request->has('is_active'),
        ]);

        if ($validated['pricing_type'] !== 'free') {
            ProductPricing::create([
                'product_id' => $product->id,
                'currency_code' => $validated['currency_code'] ?? (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
                'setup_fee' => $validated['setup_fee'] ?? 0,
                'monthly' => $validated['monthly'],
                'quarterly' => $validated['quarterly'],
                'semi_annually' => $validated['semi_annually'],
                'annually' => $validated['annually'],
                'biennially' => $validated['biennially'],
                'triennially' => $validated['triennially'],
            ]);
        }

        return redirect()->route('admin.products.index')->with('status', 'Product created successfully');
    }

    public function edit(Product $product)
    {
        $product->load('pricings');
        
        $whmPackages = [];
        $server = \App\Models\Server::where('status', 'active')->first();
        if ($server) {
            $whmService = app(\App\Services\WhmProvisioningService::class);
            $packages = $whmService->listPackages($server);
            foreach ($packages as $pkg) {
                $whmPackages[] = $pkg['name'];
            }
        }
        
        return view('admin.products.edit', compact('product', 'whmPackages'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:hosting,domain,addon',
            'whm_package' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'pricing_type' => 'required|in:free,one-time,recurring',
            'require_domain' => 'boolean',
            'auto_setup' => 'required|in:payment,manual,accept',
            'is_active' => 'boolean',
            
            // Pricing validations
            'currency_code' => 'required|string|size:3',
            'setup_fee' => 'nullable|numeric|min:0',
            'monthly' => 'nullable|numeric|min:0',
            'quarterly' => 'nullable|numeric|min:0',
            'semi_annually' => 'nullable|numeric|min:0',
            'annually' => 'nullable|numeric|min:0',
            'biennially' => 'nullable|numeric|min:0',
            'triennially' => 'nullable|numeric|min:0',
        ]);

        $product->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'whm_package' => $validated['whm_package'],
            'description' => $validated['description'],
            'pricing_type' => $validated['pricing_type'],
            'require_domain' => $request->has('require_domain'),
            'auto_setup' => $validated['auto_setup'],
            'is_active' => $request->has('is_active'),
        ]);

        if ($validated['pricing_type'] !== 'free') {
            $pricing = $product->pricings()->where('currency_code', $validated['currency_code'])->first();
            
            $pricingData = [
                'setup_fee' => $validated['setup_fee'] ?? 0,
                'monthly' => $validated['monthly'],
                'quarterly' => $validated['quarterly'],
                'semi_annually' => $validated['semi_annually'],
                'annually' => $validated['annually'],
                'biennially' => $validated['biennially'],
                'triennially' => $validated['triennially'],
            ];

            if ($pricing) {
                $pricing->update($pricingData);
            } else {
                $product->pricings()->create(array_merge(['currency_code' => $validated['currency_code']], $pricingData));
            }
        }

        return redirect()->route('admin.products.index')->with('status', 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('status', 'Product deleted successfully');
    }

    public function show($product)
    {
        abort(501, 'Not implemented');
    }
}
