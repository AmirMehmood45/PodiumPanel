<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleMarketplaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ModuleMarketplaceController extends Controller
{
    public function index(ModuleMarketplaceService $marketplace): JsonResponse
    {
        return response()->json([
            'available_packages' => $marketplace->availablePackages(),
            'installed_modules' => $marketplace->installedModules(),
        ]);
    }

    public function install(Request $request, ModuleMarketplaceService $marketplace): JsonResponse
    {
        $validated = $request->validate([
            'package' => ['required', 'string', 'max:255'],
        ]);

        try {
            $manifest = $marketplace->install($validated['package'], $request->user());
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Module installed in disabled state.',
            'module' => $manifest,
        ], 201);
    }

    public function enable(string $module, Request $request, ModuleMarketplaceService $marketplace): JsonResponse
    {
        try {
            $marketplace->enable($module, $request->user());
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['message' => 'Module enabled.']);
    }

    public function disable(string $module, Request $request, ModuleMarketplaceService $marketplace): JsonResponse
    {
        try {
            $marketplace->disable($module, $request->user());
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['message' => 'Module disabled.']);
    }
}
