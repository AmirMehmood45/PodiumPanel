<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = \App\Models\Invoice::where('user_id', $request->user()->getOwnerId())
            ->with('items');

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search !== '') {
            $query->where('id', 'LIKE', '%' . $request->search . '%');
        }

        $invoices = $query->orderBy('due_date', $request->get('sort', 'desc'))
            ->paginate(20)
            ->withQueryString();

        return view('client.invoices.index', compact('invoices'));
    }

    public function print(Request $request, \App\Models\Invoice $invoice)
    {
        if ($invoice->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $invoice->load(['items', 'transactions']);
        return view('client.invoices.print', compact('invoice'));
    }

    public function show(Request $request, \App\Models\Invoice $invoice)
    {
        if ($invoice->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $paymentMethods = \App\Models\PaymentMethod::where('user_id', $request->user()->getOwnerId())
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('client.invoices.show', compact('invoice', 'paymentMethods'));
    }

    public function pay(Request $request, \App\Models\Invoice $invoice)
    {
        if ($invoice->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $request->validate([
            'gateway' => 'required|in:stripe,paypal',
        ]);

        if ($invoice->status === 'paid') {
            return redirect()->back()->with('error', 'This invoice is already paid.');
        }

        return redirect()
            ->back()
            ->with('error', 'Online payments are unavailable until gateway verification is configured. Please use the payment instructions on this invoice or contact support.');
    }

    public function download(\Illuminate\Http\Request $request, $invoice)
    {
        abort(501, 'Not implemented');
    }
}
