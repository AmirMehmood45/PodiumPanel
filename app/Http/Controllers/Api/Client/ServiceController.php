<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Api\ApiController;
use App\Models\ClientService;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\BillingService;
use App\Services\FraudProtectionService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['product', 'server'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($query) use ($search): void {
                $query->where('domain', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        return $this->paginated($query->paginate(15));
    }

    public function show(Request $request, int $service): JsonResponse
    {
        $service = ClientService::where('user_id', $request->user()->getOwnerId())
            ->with(['product', 'server', 'uptimeMonitors'])
            ->findOrFail($service);

        return response()->json(['data' => $service]);
    }

    public function order(
        Request $request,
        FraudProtectionService $fraudService,
        BillingService $billingService,
        NotificationService $notifications
    ): JsonResponse {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'domain' => ['nullable', 'string'],
            'billing_cycle' => ['required', 'string', 'in:monthly,quarterly,semi_annually,annually,biennially,triennially,one-time,free'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $owner = User::findOrFail($user->getOwnerId());
        $fraudCheck = $fraudService->checkFraud($request, $user);

        if ($fraudCheck['is_fraud']) {
            return response()->json([
                'message' => 'Order declined: ' . $fraudCheck['reason'],
            ], 422);
        }

        if ($fraudCheck['requires_review'] ?? false) {
            return response()->json([
                'message' => 'Order held for manual review: ' . $fraudCheck['reason'],
            ], 202);
        }

        $product = Product::with('pricings')->findOrFail($validated['product_id']);
        $pricing = $product->pricings->first();
        $amount = 0.0;
        $setupFee = 0.0;

        if ($product->pricing_type !== 'free' && $pricing) {
            $cycle = $validated['billing_cycle'];
            $amount = (float) ($product->pricing_type === 'recurring' ? $pricing->{$cycle} : $pricing->monthly);
            $setupFee = (float) ($pricing->setup_fee ?? 0);
        }

        $service = ClientService::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'domain' => $validated['domain'] ?? null,
            'status' => 'pending',
            'billing_cycle' => $validated['billing_cycle'],
            'recurring_amount' => $amount,
            'next_due_date' => now(),
        ]);

        $invoice = null;

        if ($product->pricing_type !== 'free') {
            $lineItems = [];

            if ($amount > 0) {
                $lineItems[] = [
                    'description' => $product->name . ' - ' . ucfirst($validated['billing_cycle']),
                    'amount' => $amount,
                    'related_service_id' => $service->id,
                    'product_id' => $product->id,
                ];
            }

            if ($setupFee > 0) {
                $lineItems[] = [
                    'description' => 'Setup Fee',
                    'amount' => $setupFee,
                    'product_id' => $product->id,
                ];
            }

            $invoice = $billingService->createInvoiceForItems(
                $owner,
                $lineItems,
                [
                    'currency' => $pricing->currency_code ?? (Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
                    'due_date' => now(),
                ],
                $validated['coupon_code'] ?? null,
            )->load('items');

            if ($user->phone) {
                $notifications->sendWhatsApp($user->phone, 'Your order for ' . $product->name . ' has been received. Please pay invoice #' . $invoice->id . ' to activate.');
            }
        } elseif ($user->phone) {
            $notifications->sendWhatsApp($user->phone, 'Your free service ' . $product->name . ' has been activated!');
        }

        return response()->json([
            'message' => 'Service ordered successfully.',
            'service' => $service->fresh(['product', 'server']),
            'invoice' => $invoice,
        ], 201);
    }
}
