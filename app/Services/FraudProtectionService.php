<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MaxMind\MinFraud\ServiceClient;
use Throwable;

class FraudProtectionService
{
    private const FAILURE_POLICY_OPEN = 'fail_open';
    private const FAILURE_POLICY_CLOSED = 'fail_closed';
    private const FAILURE_POLICY_REVIEW = 'manual_review';

    /**
     * Checks if a request is fraudulent using a mock MaxMind API integration.
     *
     * @param Request $request
     * @param User $user
     * @return array ['is_fraud' => bool, 'requires_review' => bool, 'reason' => string|null, 'policy' => string|null]
     */
    public function checkFraud(Request $request, User $user)
    {
        $ip = $request->ip();

        Log::info("Running Fraud Protection check via MaxMind for User: {$user->email}, IP: {$ip}");

        [$accountId, $licenseKey] = $this->maxMindCredentials();

        if (!$accountId || !$licenseKey) {
            return $this->failureResult('MaxMind API credentials missing.');
        }

        try {
            $client = $this->createClient((int) $accountId, $licenseKey);

            // Send the IP and user details for scoring
            $scoreResponse = $client->withDevice(['ip_address' => $ip])
                                    ->withEmail(['address' => $user->email])
                                    ->score();

            // Typically, a score > 75 is considered high risk
            $riskScore = (float) ($scoreResponse->riskScore ?? 0);

            if ($riskScore > 75) {
                Log::warning("Fraud Protection triggered! User {$user->email} flagged with risk score: {$riskScore}");

                return [
                    'is_fraud' => true,
                    'requires_review' => false,
                    'reason' => "High risk score ({$riskScore}) detected by MaxMind minFraud.",
                    'policy' => null,
                ];
            }

            return [
                'is_fraud' => false,
                'requires_review' => false,
                'reason' => null,
                'policy' => null,
            ];

        } catch (Throwable $e) {
            Log::error('MaxMind API Error: ' . $e->getMessage());

            return $this->failureResult('MaxMind API error.');
        }
    }

    protected function createClient(int $accountId, string $licenseKey)
    {
        return new ServiceClient($accountId, $licenseKey);
    }

    protected function maxMindCredentials(): array
    {
        return [
            Setting::where('key', 'maxmind_account_id')->value('value') ?: env('MAXMIND_ACCOUNT_ID'),
            Setting::where('key', 'maxmind_license_key')->value('value') ?: env('MAXMIND_LICENSE_KEY'),
        ];
    }

    private function failureResult(string $baseReason): array
    {
        $policy = $this->failurePolicy();

        Log::warning("{$baseReason} Fraud failure policy: {$policy}.");

        if ($policy === self::FAILURE_POLICY_CLOSED) {
            return [
                'is_fraud' => true,
                'requires_review' => false,
                'reason' => "{$baseReason} Order declined by fraud fail-closed policy.",
                'policy' => $policy,
            ];
        }

        if ($policy === self::FAILURE_POLICY_REVIEW) {
            return [
                'is_fraud' => false,
                'requires_review' => true,
                'reason' => "{$baseReason} Order requires manual fraud review.",
                'policy' => $policy,
            ];
        }

        return [
            'is_fraud' => false,
            'requires_review' => false,
            'reason' => null,
            'policy' => $policy,
        ];
    }

    private function failurePolicy(): string
    {
        $policy = strtolower((string) (Setting::getValue('fraud_failure_policy', env('FRAUD_FAILURE_POLICY', self::FAILURE_POLICY_OPEN))));
        $policy = str_replace('-', '_', trim($policy));

        return in_array($policy, [
            self::FAILURE_POLICY_OPEN,
            self::FAILURE_POLICY_CLOSED,
            self::FAILURE_POLICY_REVIEW,
        ], true) ? $policy : self::FAILURE_POLICY_OPEN;
    }
}
