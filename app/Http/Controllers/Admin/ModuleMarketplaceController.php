<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleMarketplaceService;
use Illuminate\Http\Request;
use RuntimeException;

class ModuleMarketplaceController extends Controller
{
    public function index(ModuleMarketplaceService $marketplace)
    {
        return view('admin.module-marketplace.index', [
            'availablePackages' => $marketplace->availablePackages(),
            'installedModules' => $marketplace->installedModules(),
        ]);
    }

    public function install(Request $request, ModuleMarketplaceService $marketplace)
    {
        $validated = $request->validate([
            'package' => ['required', 'string', 'max:255'],
        ]);

        try {
            $manifest = $marketplace->install($validated['package'], $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Module {$manifest['name']} installed in disabled state.");
    }

    public function enable(string $module, Request $request, ModuleMarketplaceService $marketplace)
    {
        try {
            $marketplace->enable($module, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Module {$module} enabled.");
    }

    public function disable(string $module, Request $request, ModuleMarketplaceService $marketplace)
    {
        try {
            $marketplace->disable($module, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Module {$module} disabled.");
    }
}
