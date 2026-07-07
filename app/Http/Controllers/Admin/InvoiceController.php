<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Services\InvoiceAccountingService;
use App\Services\InvoicePaymentCompletionService;
use App\Services\PaymentRefundService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function($u) use ($search) {
                      $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invoices = $query->paginate(15)->withQueryString();
        
        return view('admin.invoices.index', compact('invoices'));
    }

    public function share(Invoice $invoice)
    {
        // Generate a signed route valid for 30 days
        $url = \Illuminate\Support\Facades\URL::signedRoute('client.invoices.guest', ['invoice' => $invoice->id], now()->addDays(30));
        return back()->with('status', 'Shareable Link: ' . $url);
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['user', 'items', 'transactions', 'adjustments.admin']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.invoices.pdf', compact('invoice'));
        return $pdf->download('invoice_' . $invoice->invoice_number . '.pdf');
    }

    public function export(\App\Services\ExportService $exporter, Request $request)
    {
        $query = Invoice::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function($u) use ($search) {
                      $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invoices = $query->get();
        
        $columns = [
            'invoice_number' => 'Invoice #',
            'user.name' => 'Client Name',
            'user.email' => 'Client Email',
            'subtotal' => 'Subtotal',
            'tax' => 'Tax',
            'total' => 'Total',
            'currency' => 'Currency',
            'status' => 'Status',
            'due_date' => 'Due Date',
            'created_at' => 'Date Created'
        ];

        return $exporter->toCsv($invoices, $columns, 'invoices_export_' . date('Y-m-d'));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['user', 'items', 'transactions', 'adjustments.admin']);
        return view('admin.invoices.show', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,unpaid,paid,cancelled,refunded'
        ]);

        $oldStatus = $invoice->status;
        $invoice->setBillingStatus($validated['status']);

        if ($oldStatus !== 'paid' && $validated['status'] === 'paid') {
            event(new \App\Events\InvoicePaid($invoice));
        }

        return back()->with('status', 'Invoice status updated successfully');
    }

    public function recordPayment(Request $request, Invoice $invoice, InvoicePaymentCompletionService $payments)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'gateway' => ['required', 'in:bank_transfer,cash,manual_stripe'],
            'transaction_id' => ['required', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($invoice->status === 'paid') {
            return back()->withErrors([
                'payment' => 'This invoice is already paid.',
            ]);
        }

        $balanceDue = $invoice->balanceDue();
        $amount = round((float) $validated['amount'], 2);

        if ($balanceDue <= 0.0) {
            return back()->withErrors([
                'payment' => 'This invoice has no outstanding balance.',
            ]);
        }

        if ($amount > $balanceDue) {
            return back()->withErrors([
                'amount' => 'Manual payment cannot exceed the outstanding balance.',
            ])->withInput();
        }

        if ($validated['gateway'] === 'bank_transfer') {
            $transaction = $payments->recordPendingBankTransfer(
                invoice: $invoice,
                transactionId: trim($validated['transaction_id']),
                amount: $amount,
                currency: $invoice->currency,
                admin: $request->user(),
                notes: filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
            );

            if (! $transaction) {
                return back()->withErrors([
                    'payment' => 'Unable to record this bank transfer receipt. Check that the transaction ID is unique and the invoice is still unpaid.',
                ])->withInput();
            }

            return back()->with('status', 'Bank transfer receipt recorded pending reconciliation.');
        }

        $completed = $payments->recordVerifiedPayment(
            invoice: $invoice,
            gateway: $validated['gateway'],
            transactionId: trim($validated['transaction_id']),
            amount: $amount,
            currency: $invoice->currency,
        );

        if (! $completed) {
            return back()->withErrors([
                'payment' => 'Unable to record this payment. Check that the transaction ID is unique and the invoice is still unpaid.',
            ])->withInput();
        }

        return back()->with(
            'status',
            $invoice->fresh()->status === 'paid'
                ? 'Manual payment recorded successfully.'
                : 'Partial manual payment recorded successfully.'
        );
    }

    public function reconcilePayment(
        Request $request,
        Invoice $invoice,
        Transaction $transaction,
        InvoicePaymentCompletionService $payments,
    ) {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) $transaction->invoice_id !== (int) $invoice->id) {
            abort(404);
        }

        $completed = $payments->reconcilePendingBankTransfer(
            transaction: $transaction,
            admin: $request->user(),
            notes: filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
        );

        if (! $completed) {
            return back()->withErrors([
                'payment' => 'Unable to reconcile this bank transfer. Check that it is still pending and does not exceed the outstanding balance.',
            ])->withInput();
        }

        return back()->with(
            'status',
            $invoice->fresh()->status === 'paid'
                ? 'Bank transfer reconciled and invoice marked paid.'
                : 'Bank transfer reconciled successfully.'
        );
    }

    public function recordAdjustment(Request $request, Invoice $invoice, InvoiceAccountingService $accounting)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric'],
            'tax' => ['nullable', 'numeric'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $accounting->recordAdjustment(
                invoice: $invoice,
                amount: (float) $validated['amount'],
                tax: (float) ($validated['tax'] ?? 0),
                reason: trim($validated['reason']),
                admin: $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['adjustment' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Invoice adjustment recorded successfully.');
    }

    public function void(Request $request, Invoice $invoice, InvoiceAccountingService $accounting)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $accounting->voidInvoice($invoice, trim($validated['reason']), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['void' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Invoice voided with an immutable adjustment record.');
    }

    public function recordCreditNote(Request $request, Invoice $invoice, InvoiceAccountingService $accounting)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $accounting->recordCreditNote(
                invoice: $invoice,
                amount: (float) $validated['amount'],
                reason: trim($validated['reason']),
                admin: $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['credit_note' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Credit note recorded successfully.');
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'action' => 'required|in:mark_paid,mark_unpaid,delete',
            'ids' => 'required|array',
            'ids.*' => 'exists:invoices,id'
        ]);

        $invoices = Invoice::whereIn('id', $request->ids)->get();

        foreach ($invoices as $invoice) {
            if ($request->action === 'mark_paid') {
                $oldStatus = $invoice->status;
                $invoice->markPaid();
                if ($oldStatus !== 'paid') {
                    event(new \App\Events\InvoicePaid($invoice));
                }
            } elseif ($request->action === 'mark_unpaid') {
                $invoice->markUnpaid();
            } elseif ($request->action === 'delete') {
                $invoice->delete();
            }
        }

        return back()->with('status', count($request->ids) . ' invoices processed successfully.');
    }

    public function store(Request $request)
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

    public function refund(Request $request, $id, InvoiceAccountingService $accounting, PaymentRefundService $refunds)
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = Invoice::with('transactions')->findOrFail($id);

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

        $reason = $validated['reason'] ?? 'Manual refund';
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
