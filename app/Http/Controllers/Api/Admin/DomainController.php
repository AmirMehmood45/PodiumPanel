<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Domain::with('user:id,name,email')
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('domain_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $paginator = $query->paginate(15);
        $paginator->getCollection()->each->makeHidden(['transfer_auth_code']);

        return $this->paginated($paginator);
    }

    public function show(int $domain): JsonResponse
    {
        $domain = Domain::with('user:id,name,email')
            ->findOrFail($domain)
            ->makeHidden(['transfer_auth_code']);

        return response()->json(['data' => $domain]);
    }
}
