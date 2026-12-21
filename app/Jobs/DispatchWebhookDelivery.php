<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DispatchWebhookDelivery implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public int $deliveryId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $delivery = WebhookDelivery::with('subscription')->findOrFail($this->deliveryId);
        $subscription = $delivery->subscription;

        if (! $subscription || ! $subscription->is_active) {
            $delivery->forceFill([
                'status' => WebhookDelivery::STATUS_FAILED,
                'last_error' => 'Webhook subscription is inactive.',
            ])->save();

            return;
        }

        $timestamp = (string) now()->timestamp;
        $payload = $delivery->payload;
        $signature = static::signature($subscription->secret, $timestamp, $payload);

        $delivery->increment('attempts');

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->timeout(10)
                ->withHeaders([
                    'User-Agent' => 'WHMCS-Audit-Webhooks/1.0',
                    'X-Webhook-Event' => $delivery->event,
                    'X-Webhook-Delivery' => (string) $delivery->event_id,
                    'X-Webhook-Timestamp' => $timestamp,
                    'X-Webhook-Signature' => $signature,
                ])
                ->post($subscription->url, $payload);

            $body = Str::limit($response->body(), 2000, '');

            if ($response->successful()) {
                $delivery->forceFill([
                    'status' => WebhookDelivery::STATUS_DELIVERED,
                    'response_status' => $response->status(),
                    'response_body' => $body,
                    'last_error' => null,
                    'next_retry_at' => null,
                    'delivered_at' => now(),
                ])->save();

                $subscription->forceFill([
                    'last_delivered_at' => now(),
                ])->save();

                return;
            }

            $this->markFailedAttempt($delivery, $response->status(), $body, "HTTP {$response->status()}");
        } catch (ConnectionException $exception) {
            $this->markFailedAttempt($delivery, null, null, $exception->getMessage());
        }
    }

    public static function signature(string $secret, string $timestamp, array $payload): string
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);

        return 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    private function markFailedAttempt(WebhookDelivery $delivery, ?int $status, ?string $body, string $error): void
    {
        $attempts = (int) $delivery->fresh()->attempts;
        $finalFailure = $attempts >= $this->tries;

        $delivery->forceFill([
            'status' => $finalFailure ? WebhookDelivery::STATUS_FAILED : WebhookDelivery::STATUS_PENDING,
            'response_status' => $status,
            'response_body' => $body,
            'last_error' => $error,
            'next_retry_at' => $finalFailure ? null : now()->addSeconds($this->backoff()[min($attempts - 1, 2)]),
        ])->save();

        $delivery->subscription?->forceFill([
            'last_failed_at' => now(),
        ])->save();

        if (! $finalFailure && $this->job) {
            $this->release($this->backoff()[min($attempts - 1, 2)]);
        }
    }
}
