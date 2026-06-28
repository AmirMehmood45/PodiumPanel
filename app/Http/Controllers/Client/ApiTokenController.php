<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index(Request $request)
    {
        $tokens = $request->user()->tokens;
        return view('client.api-tokens.index', compact('tokens'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $token = $request->user()->createToken($request->name);

        \App\Models\ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'Created API Token',
            'description' => "Created API token: {$request->name}",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);

        return redirect()->route('client.api-tokens.index')
                         ->with('flash_token', $token->plainTextToken)
                         ->with('success', 'Token created successfully! Please copy it now, as you will not be able to see it again.');
    }

    public function destroy(Request $request, $tokenId)
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();

        \App\Models\ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'Revoked API Token',
            'description' => "Revoked API token ID: {$tokenId}",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);

        return redirect()->route('client.api-tokens.index')->with('success', 'Token revoked successfully.');
    }
}
