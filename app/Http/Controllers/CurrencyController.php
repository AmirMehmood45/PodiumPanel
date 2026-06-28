<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function switch(Request $request)
    {
        $validated = $request->validate([
            'currency_code' => 'required|string|exists:currencies,code',
        ]);

        session(['currency_code' => $validated['currency_code']]);

        return back();
    }
}
