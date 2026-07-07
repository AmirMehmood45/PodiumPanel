<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Api\ApiController;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['product', 'invoice', 'service'])
            ->where('user_id', $request->user()->getOwnerId())
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%");
            });
        }

        return $this->paginated($query->paginate(15));
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $order = Order::with(['product', 'invoice.items', 'service'])
            ->where('user_id', $request->user()->getOwnerId())
            ->findOrFail($order);

        return response()->json(['data' => $order]);
    }
}
