<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

        return view('client.invoices.show', compact('invoice'));
    }

    public function pay(Request $request, \App\Models\Invoice $invoice)
    {
        if ($invoice->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        if ($invoice->status === 'paid') {
            return redirect()->back()->with('error', 'This invoice is already paid.');
        }

        $gateway = $request->input('gateway');

        // Setup auto-capture token (mock)
        $user = $request->user();
        if (!$user->stripe_id && $gateway === 'stripe') {
            $user->stripe_id = 'cus_' . \Illuminate\Support\Str::random(14);
            $user->save();
        }

        // Process payment
        $invoice->update(['status' => 'paid']);

        \App\Models\Transaction::create([
            'invoice_id' => $invoice->id,
            'transaction_id' => 'txn_' . \Illuminate\Support\Str::random(16),
            'gateway' => $gateway,
            'amount' => $invoice->total,
            'status' => 'success'
        ]);

        // Provision services associated with this order (if it's the first invoice)
        $provisioning = app(ProvisioningService::class);
        $invoice->loadMissing('items.service');

        foreach ($invoice->items as $item) {
            if ($item->service && $item->service->status === 'pending') {
                try {
                    if ($provisioning->provisionAccount($item->service)) {
                        $item->service->update(['status' => 'active']);
                    } else {
                        Log::error("Provisioning failed for service #{$item->service->id}: provisioning service returned false");
                    }
                } catch (\Exception $e) {
                    Log::error("Provisioning failed: " . $e->getMessage());
                }
            }
        }

        return redirect()->back()->with('success', 'Payment successful! Thank you.');
    }

    public function download(\Illuminate\Http\Request $request, $invoice)
    {
        abort(501, 'Not implemented');
    }
}
