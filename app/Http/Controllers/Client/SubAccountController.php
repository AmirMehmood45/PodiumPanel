<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SubAccountPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;

class SubAccountController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Only main accounts can manage sub-accounts
        if ($user->isSubAccount()) {
            return redirect()->route('dashboard')->with('error', 'Sub-accounts cannot manage other sub-accounts.');
        }

        $subAccounts = $user->subAccounts()->with('subAccountPermissions')->get();

        return view('client.sub-accounts.index', compact('subAccounts'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        
        if ($user->isSubAccount()) {
            abort(403);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $subAccount = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'parent_id' => $user->id,
            'email_verified_at' => now(), // Auto verify sub accounts for simplicity
        ]);

        SubAccountPermission::create([
            'user_id' => $subAccount->id,
            'manage_services' => $request->has('manage_services'),
            'manage_invoices' => $request->has('manage_invoices'),
            'manage_tickets' => $request->has('manage_tickets'),
            'manage_funds' => $request->has('manage_funds'),
        ]);

        \App\Models\ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Created Sub-Account',
            'description' => "Created sub-account for {$subAccount->email}",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);

        return redirect()->route('client.sub-accounts.index')->with('success', 'Sub-account created successfully.');
    }

    public function update(Request $request, User $subAccount)
    {
        $user = auth()->user();
        
        if ($user->isSubAccount() || $subAccount->parent_id !== $user->id) {
            abort(403);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $subAccount->id],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $subAccount->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        if ($request->filled('password')) {
            $subAccount->update([
                'password' => Hash::make($request->password),
            ]);
        }

        $permissions = $subAccount->subAccountPermissions ?: new SubAccountPermission(['user_id' => $subAccount->id]);
        $permissions->manage_services = $request->has('manage_services');
        $permissions->manage_invoices = $request->has('manage_invoices');
        $permissions->manage_tickets = $request->has('manage_tickets');
        $permissions->manage_funds = $request->has('manage_funds');
        $permissions->save();

        return redirect()->route('client.sub-accounts.index')->with('success', 'Sub-account updated successfully.');
    }

    public function destroy(User $subAccount)
    {
        $user = auth()->user();
        
        if ($user->isSubAccount() || $subAccount->parent_id !== $user->id) {
            abort(403);
        }

        $subAccount->delete();

        return redirect()->route('client.sub-accounts.index')->with('success', 'Sub-account deleted successfully.');
    }
}
