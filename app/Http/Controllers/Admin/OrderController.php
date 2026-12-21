<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'product', 'invoice', 'service'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'product', 'invoice.items', 'service', 'reviewer']);

        return view('admin.orders.show', compact('order'));
    }

    public function approve(Order $order, OrderService $orders)
    {
        if (! $order->canBeApproved()) {
            return back()->withErrors(['order' => 'This order cannot be approved from its current status.']);
        }

        $orders->approve($order, request()->user());

        return back()->with('status', 'Order approved successfully.');
    }

    public function cancel(Order $order, OrderService $orders)
    {
        if (! $order->canBeCancelled()) {
            return back()->withErrors(['order' => 'This order cannot be cancelled from its current status.']);
        }

        $orders->cancel($order, request()->user());

        return back()->with('status', 'Order cancelled successfully.');
    }
}
