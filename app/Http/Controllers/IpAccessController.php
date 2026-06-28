<?php

namespace App\Http\Controllers;

use App\Models\IpAccess;
use Illuminate\Http\Request;

class IpAccessController extends Controller
{
    public function index()
    {
        $ipAccesses = IpAccess::orderBy('created_at', 'desc')->get();
        return view('admin.ip_access.index', compact('ipAccesses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ip_address' => 'required|ip|unique:ip_accesses,ip_address',
            'type' => 'required|in:whitelist,blacklist',
            'notes' => 'nullable|string|max:255',
        ]);

        IpAccess::create($validated);

        return redirect()->back()->with('success', 'IP rule added successfully.');
    }

    public function destroy(IpAccess $ip_access)
    {
        $ip_access->delete();
        return redirect()->back()->with('success', 'IP rule removed.');
    }
}
