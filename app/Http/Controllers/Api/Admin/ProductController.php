<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->paginated(Product::with('pricings')->orderByDesc('created_at')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:hosting,domain,addon'],
            'whm_package' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'pricing_type' => ['required', 'in:free,one-time,recurring'],
            'require_domain' => ['nullable', 'boolean'],
            'auto_setup' => ['required', 'in:payment,manual,accept'],
            'is_active' => ['nullable', 'boolean'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'setup_fee' => ['nullable', 'numeric', 'min:0'],
            'monthly' => ['nullable', 'numeric', 'min:0'],
            'quarterly' => ['nullable', 'numeric', 'min:0'],
            'semi_annually' => ['nullable', 'numeric', 'min:0'],
            'annually' => ['nullable', 'numeric', 'min:0'],
            'biennially' => ['nullable', 'numeric', 'min:0'],
            'triennially' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'whm_package' => $validated['whm_package'] ?? null,
            'description' => $validated['description'] ?? null,
            'pricing_type' => $validated['pricing_type'],
            'require_domain' => (bool) ($validated['require_domain'] ?? false),
            'auto_setup' => $validated['auto_setup'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        if ($validated['pricing_type'] !== 'free') {
            ProductPricing::create([
                'product_id' => $product->id,
                'currency_code' => strtoupper($validated['currency_code'] ?? (Setting::where('key', 'currency_code')->value('value') ?? 'USD')),
                'setup_fee' => $validated['setup_fee'] ?? 0,
                'monthly' => $validated['monthly'] ?? 0,
                'quarterly' => $validated['quarterly'] ?? 0,
                'semi_annually' => $validated['semi_annually'] ?? 0,
                'annually' => $validated['annually'] ?? 0,
                'biennially' => $validated['biennially'] ?? 0,
                'triennially' => $validated['triennially'] ?? 0,
            ]);
        }

        return response()->json([
            'message' => 'Product created successfully.',
            'product' => $product->fresh('pricings'),
        ], 201);
    }
}
