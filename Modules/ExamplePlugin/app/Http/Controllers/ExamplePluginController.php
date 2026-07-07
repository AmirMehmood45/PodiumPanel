<?php

namespace Modules\ExamplePlugin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ExamplePluginController extends Controller
{
    public function index(): View
    {
        return view('exampleplugin::index', [
            'module' => config('exampleplugin'),
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'data' => [
                'name' => config('exampleplugin.name'),
                'alias' => config('exampleplugin.alias'),
                'version' => config('exampleplugin.version'),
                'capabilities' => [
                    'admin.web',
                    'admin.api',
                    'webhooks.events',
                ],
            ],
        ]);
    }
}
