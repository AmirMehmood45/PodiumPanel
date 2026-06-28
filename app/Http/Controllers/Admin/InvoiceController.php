<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;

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
        $invoice->load(['user', 'items', 'transactions']);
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
        $invoice->load(['user', 'items', 'transactions']);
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

    public function store(\Illuminate\Http\Request $request)
    {
        return response()->json(['message' => 'Not implemented'], 501);
    }

    public function refund(\Illuminate\Http\Request $request, $id)
    {
        return response()->json(['message' => 'Not implemented'], 501);
    }
}
