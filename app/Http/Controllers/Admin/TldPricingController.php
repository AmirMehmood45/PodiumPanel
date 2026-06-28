<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TldPricing;
use Illuminate\Http\Request;

class TldPricingController extends Controller
{
    public function index(Request $request)
    {
        $query = TldPricing::query();

        if ($request->filled('search')) {
            $search = str_replace('.', '', $request->search);
            $query->where('extension', 'like', '%' . $search . '%');
        }

        $pricings = $query->orderBy('extension')->paginate(50)->withQueryString();
        
        return view('admin.tld-pricing.index', compact('pricings'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'extension' => 'required|string|unique:tld_pricings',
            'register_price' => 'required|numeric|min:0',
            'renew_price' => 'required|numeric|min:0',
            'transfer_price' => 'required|numeric|min:0',
        ]);

        $ext = str_starts_with($request->extension, '.') ? $request->extension : '.' . $request->extension;

        TldPricing::create([
            'extension' => $ext,
            'register_price' => $request->register_price,
            'renew_price' => $request->renew_price,
            'transfer_price' => $request->transfer_price,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'TLD Pricing added successfully.');
    }

    public function update(Request $request, TldPricing $tldPricing)
    {
        $request->validate([
            'register_price' => 'required|numeric|min:0',
            'renew_price' => 'required|numeric|min:0',
            'transfer_price' => 'required|numeric|min:0',
        ]);

        $tldPricing->update([
            'register_price' => $request->register_price,
            'renew_price' => $request->renew_price,
            'transfer_price' => $request->transfer_price,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'TLD Pricing updated successfully.');
    }

    public function destroy(TldPricing $tldPricing)
    {
        $tldPricing->delete();
        return back()->with('success', 'TLD Pricing removed.');
    }
}
