<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Api\ApiController;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::where('user_id', $request->user()->getOwnerId())
            ->with('items')
            ->orderBy('due_date', $request->get('sort', 'desc'));

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('id', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%");
            });
        }

        return $this->paginated($query->paginate(20));
    }

    public function show(Request $request, int $invoice): JsonResponse
    {
        $invoice = Invoice::where('user_id', $request->user()->getOwnerId())
            ->with(['items', 'transactions'])
            ->findOrFail($invoice);

        return response()->json(['data' => $invoice]);
    }

    public function pay(Request $request, int $invoice): JsonResponse
    {
        $invoice = Invoice::where('user_id', $request->user()->getOwnerId())->findOrFail($invoice);

        $request->validate([
            'gateway' => ['required', 'in:stripe,paypal'],
        ]);

        if ($invoice->status === 'paid') {
            return response()->json([
                'message' => 'This invoice is already paid.',
            ], 409);
        }

        return response()->json([
            'message' => 'Online payments are unavailable until gateway verification is configured. Please use the payment instructions on this invoice or contact support.',
        ], 409);
    }
}
