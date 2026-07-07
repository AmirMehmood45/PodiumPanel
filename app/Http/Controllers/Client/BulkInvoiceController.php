<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoicePaymentCompletionService;
use App\Services\StripeCheckoutSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BulkInvoiceController extends Controller
{
    public function __construct(
        private readonly StripeCheckoutSessionService $stripe,
        private readonly InvoicePaymentCompletionService $payments,
    ) {
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'invoice_ids' => 'required|array',
            'invoice_ids.*' => 'exists:invoices,id'
        ]);

        $invoices = Invoice::whereIn('id', $request->invoice_ids)
            ->where('user_id', $request->user()->getOwnerId())
            ->where('status', 'unpaid')
            ->get();

        if ($invoices->isEmpty()) {
            return redirect()->route('client.invoices.index')->with('error', 'No valid unpaid invoices selected.');
        }

        $total = $invoices->sum(fn (Invoice $invoice): float => $invoice->balanceDue());

        return view('client.invoices.bulk-pay', compact('invoices', 'total'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'invoice_ids' => 'required|string',
            'gateway' => 'required|in:stripe,credit'
        ]);

        $ids = explode(',', $request->invoice_ids);

        $invoices = Invoice::whereIn('id', $ids)
            ->where('user_id', $request->user()->getOwnerId())
            ->where('status', 'unpaid')
            ->get();

        if ($invoices->isEmpty()) {
            return redirect()->route('client.invoices.index')->with('error', 'No valid unpaid invoices selected.');
        }

        $total = $invoices->sum(fn (Invoice $invoice): float => $invoice->balanceDue());

        if ($request->gateway === 'credit') {
            $user = \App\Models\User::find($request->user()->getOwnerId());
            if ($user->balance < $total) {
                return back()->with('error', 'Insufficient account balance.');
            }

            $completed = 0;

            foreach ($invoices as $invoice) {
                if ($this->payments->recordAccountCreditPayment($invoice, $user)) {
                    $completed++;
                }
            }

            if ($completed > 0) {
                return redirect()->route('client.invoices.index')->with('success', 'Invoices paid successfully using account credit.');
            }

            return redirect()->route('client.invoices.index')->with('error', 'No invoices were paid using account credit.');
        }

        if ($request->gateway === 'stripe') {
            $stripeSecret = config('services.stripe.secret');

            if (blank($stripeSecret)) {
                return back()->with('error', 'Stripe payments are not available.');
            }

            $lineItems = [];
            foreach ($invoices as $invoice) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => strtolower(\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
                        'unit_amount' => (int) round($invoice->balanceDue() * 100),
                        'product_data' => [
                            'name' => 'Invoice #' . $invoice->id,
                        ],
                    ],
                    'quantity' => 1,
                ];
            }

            try {
                $session = $this->stripe->create([
                    'payment_method_types' => ['card'],
                    'line_items' => $lineItems,
                    'mode' => 'payment',
                    'success_url' => route('client.invoices.bulk-success') . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('client.invoices.index'),
                    'metadata' => [
                        'bulk_invoice_ids' => $invoices->pluck('id')->implode(','),
                        'user_id' => (string) $request->user()->getOwnerId()
                    ],
                ], $stripeSecret);
            } catch (\Throwable) {
                return back()->with('error', 'Stripe payments are not available.');
            }

            return redirect($session->url);
        }

        return back()->with('error', 'Invalid gateway selected.');
    }

    public function success(Request $request)
    {
        $sessionId = $request->get('session_id');

        if (blank($sessionId)) {
            return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
        }

        try {
            $session = $this->stripe->retrieve((string) $sessionId, config('services.stripe.secret'));
            $invoiceIds = $this->metadataInvoiceIds($session);
            $metadataUserId = $this->metadataValue($session, 'user_id');
            $ownerId = (string) $request->user()->getOwnerId();

            if ($metadataUserId !== $ownerId || $invoiceIds->isEmpty()) {
                return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
            }

            $invoices = Invoice::whereIn('id', $invoiceIds)
                ->where('user_id', $ownerId)
                ->get()
                ->keyBy('id');

            if ($invoices->count() !== $invoiceIds->count()) {
                return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
            }

            if ($invoices->every(fn (Invoice $invoice): bool => $invoice->status === 'paid')) {
                return redirect()->route('client.invoices.index')->with('success', 'Invoices already processed.');
            }

            if (!$this->isValidPaidStripeSession($session, $invoices)) {
                return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
            }

            $completed = 0;

            foreach ($invoiceIds as $invId) {
                $invoice = $invoices->get((int) $invId);

                if ($invoice->status === 'paid') {
                    continue;
                }

                if ($this->payments->recordVerifiedPayment(
                    $invoice,
                    'stripe',
                    $this->bulkTransactionId((string) $session->payment_intent, (int) $invoice->id),
                    $invoice->balanceDue(),
                    strtoupper((string) ($session->currency ?? $invoice->currency)),
                )) {
                    $completed++;
                }
            }

            if ($completed > 0) {
                return redirect()->route('client.invoices.index')->with('success', 'Invoices paid successfully via Stripe.');
            }
        } catch (\Throwable) {
            return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
        }

        return redirect()->route('client.invoices.index')->with('error', 'Payment verification failed.');
    }

    private function metadataInvoiceIds(object $session): Collection
    {
        return collect(explode(',', (string) $this->metadataValue($session, 'bulk_invoice_ids')))
            ->map(fn (string $id): string => trim($id))
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->unique()
            ->values();
    }

    private function metadataValue(object $session, string $key): ?string
    {
        $metadata = $session->metadata ?? null;

        if (is_array($metadata)) {
            return isset($metadata[$key]) ? (string) $metadata[$key] : null;
        }

        if (is_object($metadata) && isset($metadata->{$key})) {
            return (string) $metadata->{$key};
        }

        return null;
    }

    private function isValidPaidStripeSession(object $session, Collection $invoices): bool
    {
        $amountTotal = (int) ($session->amount_total ?? 0);
        $expectedTotal = (int) round($invoices->sum(fn (Invoice $invoice): float => $invoice->balanceDue()) * 100);

        return ($session->payment_status ?? null) === 'paid'
            && filled($session->payment_intent ?? null)
            && $amountTotal === $expectedTotal;
    }

    private function bulkTransactionId(string $paymentIntent, int $invoiceId): string
    {
        return "{$paymentIntent}-invoice-{$invoiceId}";
    }
}
