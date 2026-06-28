<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CreditTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StripeCheckoutSessionService;
use Illuminate\Support\Facades\DB;

class FundController extends Controller
{
    public function __construct(private readonly StripeCheckoutSessionService $stripe)
    {
    }

    public function index(Request $request)
    {
        $transactions = CreditTransaction::where('user_id', auth()->user()->getOwnerId())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $accountBalance = $this->ownerUser($request)->balance;

        return view('client.funds.index', compact('transactions', 'accountBalance'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:10', 'max:5000'],
            'gateway' => ['required', 'in:stripe,paypal']
        ]);

        $amount = $request->amount;
        $user = $this->ownerUser($request);

        // Save a pending transaction
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'gateway' => $request->gateway,
            'transaction_id' => uniqid('fund_'),
            'status' => 'pending',
            'currency' => $user->currency ?? (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD')
        ]);

        if ($request->gateway === 'stripe') {
            $stripeSecret = config('services.stripe.secret');

            if (blank($stripeSecret)) {
                return back()->with('error', 'Stripe payments are not available.');
            }

            try {
                $session = $this->stripe->create([
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'price_data' => [
                            'currency' => strtolower($user->currency ?? (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD')),
                            'product_data' => [
                                'name' => 'Add Funds to Account Balance',
                            ],
                            'unit_amount' => (int) round($amount * 100), // Stripe expects cents
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'success_url' => route('client.funds.success') . '?session_id={CHECKOUT_SESSION_ID}&txn=' . $transaction->transaction_id,
                    'cancel_url' => route('client.funds.index'),
                    'metadata' => [
                        'fund_transaction_id' => $transaction->transaction_id,
                        'user_id' => (string) $user->id,
                    ],
                ], $stripeSecret);
            } catch (\Throwable) {
                return back()->with('error', 'Stripe payments are not available.');
            }

            return redirect($session->url);
        }

        // Paypal logic could go here
        return back()->with('error', 'PayPal is not configured yet.');
    }

    public function success(Request $request)
    {
        $txnId = $request->get('txn');
        $transaction = Transaction::where('transaction_id', $txnId)
            ->where('user_id', auth()->user()->getOwnerId())
            ->where('status', 'pending')
            ->firstOrFail();

        try {
            $session = $this->stripe->retrieve((string) $request->get('session_id'), config('services.stripe.secret'));
        } catch (\Throwable) {
            return redirect()->route('client.funds.index')->with('error', 'Payment verification failed.');
        }

        if ($this->isValidPaidStripeSession($session, $transaction)) {
            $paymentIntent = (string) $session->payment_intent;

            DB::transaction(function () use ($transaction, $paymentIntent): void {
                $transaction->update(['status' => 'success', 'transaction_id' => $paymentIntent]);

                $user = User::whereKey($transaction->user_id)->lockForUpdate()->firstOrFail();
                $user->balance += $transaction->amount;
                $user->save();
            });

            CreditTransaction::create([
                'user_id' => $transaction->user_id,
                'amount' => $transaction->amount,
                'type' => 'add',
                'description' => 'Added funds via Stripe',
                'transaction_id' => $paymentIntent,
            ]);

            \App\Models\ActivityLog::create([
                'user_id' => $transaction->user_id,
                'action' => 'Funds Added',
                'description' => "Added " . \App\Helpers\CurrencyHelper::format($transaction->amount) . " via Stripe.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);

            return redirect()->route('client.funds.index')->with('success', 'Funds added successfully!');
        }

        return redirect()->route('client.funds.index')->with('error', 'Payment verification failed.');
    }

    private function ownerUser(Request $request): User
    {
        return User::findOrFail($request->user()->getOwnerId());
    }

    private function isValidPaidStripeSession(object $session, Transaction $transaction): bool
    {
        $metadataTransactionId = $this->metadataValue($session, 'fund_transaction_id');
        $metadataUserId = $this->metadataValue($session, 'user_id');
        $amountTotal = (int) ($session->amount_total ?? 0);
        $expectedTotal = (int) round($transaction->amount * 100);

        return ($session->payment_status ?? null) === 'paid'
            && filled($session->payment_intent ?? null)
            && $amountTotal === $expectedTotal
            && $metadataTransactionId === $transaction->transaction_id
            && $metadataUserId === (string) $transaction->user_id;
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
}
