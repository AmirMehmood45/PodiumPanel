<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['product', 'invoice', 'service'])
            ->where('user_id', $request->user()->getOwnerId())
            ->latest()
            ->paginate(15);

        return view('client.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->getOwnerId(), 404);

        $order->load(['product', 'invoice.items', 'service']);

        return view('client.orders.show', compact('order'));
    }
}
