<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class ServerController extends ApiController
{
    public function index(): JsonResponse
    {
        $servers = Server::paginate(15);
        $servers->getCollection()->transform(fn (Server $server): Server => $server->makeHidden('api_token'));

        return $this->paginated($servers);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'hostname' => ['required', 'string', 'unique:servers,hostname'],
            'ip_address' => ['required', 'ip', 'unique:servers,ip_address'],
            'type' => ['required', 'string', 'in:cpanel,plesk,directadmin'],
            'username' => ['required', 'string'],
            'api_token' => ['required', 'string'],
            'max_accounts' => ['required', 'integer', 'min:1'],
            'nameserver_1' => ['nullable', 'string'],
            'nameserver_1_ip' => ['nullable', 'ip'],
            'nameserver_2' => ['nullable', 'string'],
            'nameserver_2_ip' => ['nullable', 'ip'],
        ]);

        $validated['api_token'] = Crypt::encryptString($validated['api_token']);
        $validated['active_accounts'] = 0;
        $validated['status'] = 'active';

        $server = Server::create($validated);

        return response()->json([
            'message' => 'Server created successfully.',
            'server' => $server->makeHidden('api_token'),
        ], 201);
    }
}
