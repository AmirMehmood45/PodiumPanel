<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Jobs\DispatchWebhookDelivery;
use App\Models\WebhookDelivery;
use App\Models\WebhookSubscription;
use App\Services\WebhookEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WebhookSubscriptionController extends ApiController
{
    public function index(): JsonResponse
    {
        $subscriptions = WebhookSubscription::withCount('deliveries')
            ->orderByDesc('created_at')
            ->paginate(15);

        return $this->paginated($subscriptions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedSubscription($request);

        $subscription = WebhookSubscription::create([
            'created_by_id' => $request->user()?->id,
            'name' => $validated['name'],
            'url' => $validated['url'],
            'secret' => $validated['secret'] ?? Str::random(48),
            'events' => array_values($validated['events']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Webhook subscription created successfully.',
            'subscription' => $subscription,
            'signing_secret' => $subscription->secret,
        ], 201);
    }

    public function show(WebhookSubscription $webhook): JsonResponse
    {
        return response()->json([
            'data' => $webhook->load(['deliveries' => fn ($query) => $query->latest()->limit(10)]),
        ]);
    }

    public function update(Request $request, WebhookSubscription $webhook): JsonResponse
    {
        $validated = $this->validatedSubscription($request, updating: true);

        $attributes = [
            'name' => $validated['name'],
            'url' => $validated['url'],
            'events' => array_values($validated['events']),
            'is_active' => $validated['is_active'] ?? true,
        ];

        if (filled($validated['secret'] ?? null)) {
            $attributes['secret'] = $validated['secret'];
        }

        $webhook->update($attributes);

        return response()->json([
            'message' => 'Webhook subscription updated successfully.',
            'subscription' => $webhook->fresh(),
        ]);
    }

    public function destroy(WebhookSubscription $webhook): JsonResponse
    {
        $webhook->update(['is_active' => false]);

        return response()->json([
            'message' => 'Webhook subscription disabled successfully.',
        ]);
    }

    public function test(WebhookSubscription $webhook, WebhookEventService $events): JsonResponse
    {
        $events->publishToSubscription($webhook, 'webhook.test', [
            'subscription_id' => $webhook->id,
            'message' => 'Webhook test delivery.',
        ]);

        return response()->json([
            'message' => 'Webhook test delivery queued.',
        ]);
    }

    public function retry(WebhookSubscription $webhook, WebhookDelivery $delivery): JsonResponse
    {
        if ($delivery->webhook_subscription_id !== $webhook->id) {
            abort(404);
        }

        if ($delivery->status === WebhookDelivery::STATUS_DELIVERED) {
            return response()->json([
                'message' => 'Delivered webhook deliveries cannot be retried.',
            ], 409);
        }

        $delivery->forceFill([
            'status' => WebhookDelivery::STATUS_PENDING,
            'next_retry_at' => null,
        ])->save();

        DispatchWebhookDelivery::dispatch($delivery->id);

        return response()->json([
            'message' => 'Webhook delivery retry queued.',
            'delivery' => $delivery->fresh(),
        ]);
    }

    private function validatedSubscription(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'starts_with:https://'],
            'secret' => [$updating ? 'nullable' : 'sometimes', 'string', 'min:16', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::in(array_merge(WebhookEventService::availableEvents(), ['webhook.test']))],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
