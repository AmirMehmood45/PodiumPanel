<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = ClientService::with(['user:id,name,email', 'product', 'server'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('domain', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        return $this->paginated($query->paginate(15));
    }

    public function show(int $service): JsonResponse
    {
        $service = ClientService::with([
            'user:id,name,email',
            'product',
            'server',
            'addons.addon',
            'configurableOptions.option',
            'configurableOptions.value',
            'moduleActions',
            'serviceChanges',
        ])->findOrFail($service);

        return response()->json(['data' => $service]);
    }
}
