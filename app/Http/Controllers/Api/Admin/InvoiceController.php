<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Invoice;
use App\Services\InvoiceAccountingService;
use App\Services\PaymentRefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with('user')->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        return $this->paginated($query->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'status' => ['nullable', 'in:draft,unpaid,paid,cancelled,refunded'],
            'currency' => ['nullable', 'string', 'size:3'],
            'due_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
            'items.*.related_service_id' => ['nullable', 'exists:client_services,id'],
            'items.*.is_prorated' => ['nullable', 'boolean'],
        ]);

        $invoice = DB::transaction(function () use ($validated): Invoice {
            $subtotal = collect($validated['items'])->sum(fn (array $item): float => (float) $item['amount']);
            $tax = collect($validated['items'])->sum(fn (array $item): float => (float) ($item['tax'] ?? 0));

            $invoice = Invoice::create([
                'user_id' => $validated['user_id'],
                'status' => $validated['status'] ?? 'unpaid',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'currency' => strtoupper($validated['currency'] ?? 'USD'),
                'due_date' => $validated['due_date'],
            ]);

            foreach ($validated['items'] as $item) {
                $invoice->items()->create([
                    'description' => $item['description'],
                    'amount' => $item['amount'],
                    'tax' => $item['tax'] ?? 0,
                    'related_service_id' => $item['related_service_id'] ?? null,
                    'is_prorated' => $item['is_prorated'] ?? false,
                ]);
            }

            if ($invoice->status === 'paid') {
                $invoice->markPaid();
            }

            return $invoice->load(['user', 'items']);
        });

        return response()->json([
            'message' => 'Invoice created successfully.',
            'invoice' => $invoice,
        ], 201);
    }

    public function refund(
        Request $request,
        int $invoice,
        InvoiceAccountingService $accounting,
        PaymentRefundService $refunds,
    ): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = Invoice::with('transactions')->findOrFail($invoice);

        if ($invoice->status !== 'paid') {
            return response()->json([
                'message' => 'Only paid invoices can be refunded.',
            ], 409);
        }

        $amount = (float) ($validated['amount'] ?? $invoice->total);

        if ($amount > (float) $invoice->total) {
            return response()->json([
                'message' => 'Refund amount cannot exceed the invoice total.',
            ], 422);
        }

        $reason = $validated['reason'] ?? 'API refund';
        $refund = $refunds->refundInvoice($invoice, $amount, $reason);

        if (! $refund->successful) {
            return response()->json([
                'message' => $refund->failureMessage ?? 'Refund could not be settled with the payment provider.',
            ], 422);
        }

        $accounting->recordCreditNote($invoice, $amount, $reason, $request->user(), $refund->refundTransactions);
        $invoice = $invoice->fresh(['user', 'items', 'transactions', 'adjustments']);

        return response()->json([
            'message' => 'Invoice refunded successfully.',
            'invoice' => $invoice,
        ]);
    }
}
