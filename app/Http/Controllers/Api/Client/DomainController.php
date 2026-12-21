<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Api\ApiController;
use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Domain::where('user_id', $request->user()->getOwnerId())
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where('domain_name', 'like', "%{$search}%");
        }

        $paginator = $query->paginate(15);
        $paginator->getCollection()->each->makeHidden(['transfer_auth_code']);

        return $this->paginated($paginator);
    }

    public function show(Request $request, int $domain): JsonResponse
    {
        $domain = Domain::where('user_id', $request->user()->getOwnerId())
            ->findOrFail($domain)
            ->makeHidden(['transfer_auth_code']);

        return response()->json(['data' => $domain]);
    }
}
