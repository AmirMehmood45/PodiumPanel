<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['user:id,name,email', 'product', 'invoice', 'service'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return $this->paginated($query->paginate(15));
    }

    public function show(int $order): JsonResponse
    {
        $order = Order::with(['user:id,name,email', 'product', 'invoice.items', 'service', 'reviewer:id,name,email'])
            ->findOrFail($order);

        return response()->json(['data' => $order]);
    }

    public function approve(Request $request, int $order, OrderService $orders): JsonResponse
    {
        $order = Order::findOrFail($order);

        if (! $order->canBeApproved()) {
            return response()->json([
                'message' => 'This order cannot be approved from its current status.',
            ], 409);
        }

        $orders->approve($order, $request->user());

        return response()->json([
            'message' => 'Order approved successfully.',
            'order' => $order->fresh(['user:id,name,email', 'product', 'invoice', 'service', 'reviewer:id,name,email']),
        ]);
    }

    public function cancel(Request $request, int $order, OrderService $orders): JsonResponse
    {
        $order = Order::findOrFail($order);

        if (! $order->canBeCancelled()) {
            return response()->json([
                'message' => 'This order cannot be cancelled from its current status.',
            ], 409);
        }

        $orders->cancel($order, $request->user());

        return response()->json([
            'message' => 'Order cancelled successfully.',
            'order' => $order->fresh(['user:id,name,email', 'product', 'invoice', 'service', 'reviewer:id,name,email']),
        ]);
    }
}
