<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StagingEvidenceValidationTest extends TestCase
{
    public function test_staging_evidence_validation_fails_for_pending_repository_log(): void
    {
        $this->artisan('deploy:validate-staging-evidence')
            ->expectsOutputToContain('Staging launch evidence validation')
            ->expectsOutputToContain('production-runtime (Production runtime confirmation): result must be Pass.')
            ->expectsOutputToContain('provider-read-checks (Provider credentials and read checks): result must be Pass.')
            ->assertExitCode(1);
    }

    public function test_staging_evidence_validation_passes_with_complete_redacted_evidence(): void
    {
        $path = storage_path('framework/testing/aud036-complete-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $this->completeEvidenceLog());

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutput('Staging launch evidence validation')
                ->expectsOutput('All required external staging evidence rows are complete.')
                ->assertExitCode(0);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_rejects_placeholder_values(): void
    {
        $path = storage_path('framework/testing/aud036-incomplete-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace('release_ticket: REL-2026-07-06', 'Pending', $this->completeEvidenceLog()));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('production-runtime (Production runtime confirmation): local record must contain concrete redacted evidence.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_rejects_duplicate_evidence_rows(): void
    {
        $path = storage_path('framework/testing/aud036-duplicate-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        $runtimeRow = '| production-runtime | `AUD-003`, `AUD-036` | staging-web-1 | php -v and php-fpm status page | host: staging-web-1 php-fpm 8.3.31 | release_ticket: REL-2026-07-06 | Pass | runtime image rollback ami-123456 recorded | ops 2026-07-06 02:45 PKT | Runtime confirmed. |';
        File::put($path, str_replace($runtimeRow, $runtimeRow.PHP_EOL.$runtimeRow, $this->completeEvidenceLog()));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('Evidence table contains duplicate evidence row [production-runtime].')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_rejects_vague_non_placeholder_values(): void
    {
        $path = storage_path('framework/testing/aud036-vague-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace('host: staging-web-1 php-fpm 8.3.31', 'runtime checked successfully', $this->completeEvidenceLog()));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('production-runtime (Production runtime confirmation): provider record must include host:, php-fpm.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_requires_owner_iso_dates(): void
    {
        $path = storage_path('framework/testing/aud036-vague-owner-date-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace('ops 2026-07-06 02:45 PKT', 'ops completed today', $this->completeEvidenceLog()));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('production-runtime (Production runtime confirmation): owner/date must include an ISO date (YYYY-MM-DD).')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_requires_real_owner_iso_dates(): void
    {
        $path = storage_path('framework/testing/aud036-invalid-owner-date-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace('ops 2026-07-06 02:45 PKT', 'ops 2026-99-99 02:45 PKT', $this->completeEvidenceLog()));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('production-runtime (Production runtime confirmation): owner/date must include a valid ISO calendar date.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_requires_payment_provider_labels_in_read_checks(): void
    {
        $path = storage_path('framework/testing/aud036-provider-read-labels-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace(
            'whm: listpkgs pkg-count 12; namecheap: sandbox account nc-20260706; stripe: test key redacted; paypal: sandbox client redacted; jazzcash: sandbox merchant redacted',
            'whm: listpkgs pkg-count 12; namecheap: sandbox account nc-20260706',
            $this->completeEvidenceLog()
        ));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('provider-read-checks (Provider credentials and read checks): provider record must include stripe:, paypal:, jazzcash:.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_rejects_unredacted_secret_like_values(): void
    {
        $path = storage_path('framework/testing/aud036-secret-leak-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace(
            'stripe_pi: pi_...1234; paypal_capture: cap_...5678; jazzcash_tx: jc_...9012',
            'stripe_pi: pi_...1234; stripe_secret: sk_test_abcdefghijklmnopqrstuvwxyz; paypal_capture: cap_...5678; jazzcash_tx: jc_...9012',
            $this->completeEvidenceLog()
        ));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('payment-settlement-drill: provider record contains unredacted secret-like evidence; store only redacted identifiers.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    public function test_staging_evidence_validation_rejects_env_style_secret_assignments(): void
    {
        $path = storage_path('framework/testing/aud036-env-secret-leak-staging-evidence.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace(
            'whm: listpkgs pkg-count 12; namecheap: sandbox account nc-20260706; stripe: test key redacted; paypal: sandbox client redacted; jazzcash: sandbox merchant redacted',
            'whm: listpkgs pkg-count 12; namecheap: sandbox account nc-20260706; PAYPAL_CLIENT_SECRET=paypal-sandbox-secret-value; stripe: test key redacted; paypal: sandbox client redacted; jazzcash: sandbox merchant redacted',
            $this->completeEvidenceLog()
        ));

        try {
            $this->artisan('deploy:validate-staging-evidence', ['--evidence-log' => $path])
                ->expectsOutputToContain('provider-read-checks: provider record contains unredacted secret-like evidence; store only redacted identifiers.')
                ->assertExitCode(1);
        } finally {
            File::delete($path);
        }
    }

    private function completeEvidenceLog(): string
    {
        return <<<'MARKDOWN'
# Staging Evidence Log

| Evidence key | Audit IDs | Environment | Command/workflow | Provider record | Local record | Result | Rollback | Owner/date | Notes |
|---|---|---|---|---|---|---|---|---|---|
| production-runtime | `AUD-003`, `AUD-036` | staging-web-1 | php -v and php-fpm status page | host: staging-web-1 php-fpm 8.3.31 | release_ticket: REL-2026-07-06 | Pass | runtime image rollback ami-123456 recorded | ops 2026-07-06 02:45 PKT | Runtime confirmed. |
| provider-read-checks | `AUD-002`, `AUD-036` | staging-billing | deploy:validate-staging-providers --require-credentials --run-read-checks | whm: listpkgs pkg-count 12; namecheap: sandbox account nc-20260706; stripe: test key redacted; paypal: sandbox client redacted; jazzcash: sandbox merchant redacted | release_ticket: REL-2026-07-06 | Pass | no write cleanup required for read checks | ops 2026-07-06 02:50 PKT | Read checks passed. |
| whm-write-drill | `AUD-019`, `AUD-039` | staging-whm | whm:test plus lifecycle UI drill | whm-acct: aud036-20260706 terminated | module_action: 91 | Pass | disposable cPanel account terminated and verified absent | ops 2026-07-06 03:00 PKT | Lifecycle writes passed. |
| registrar-write-drill | `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`, `AUD-040` | namecheap-sandbox | register/renew/transfer/dns/contact workflow | namecheap-order: nc-...7890; domain: aud036-example.test | domain: 27 | Pass | sandbox domain left in provider cleanup queue note CLN-77 | ops 2026-07-06 03:15 PKT | Registrar writes passed. |
| payment-settlement-drill | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | payment sandboxes | checkout, webhook replay, refund, settlement import | stripe_pi: pi_...1234; paypal_capture: cap_...5678; jazzcash_tx: jc_...9012 | invoice: 404; ledger_export: ledger-20260706.csv | Pass | refunds completed and test invoices voided | ops 2026-07-06 03:40 PKT | Payment evidence complete. |
| queue-scheduler-mail | `AUD-013`, `AUD-027`, `AUD-042` | staging-billing | deploy:probe-queue --timeout=60; schedule:run; mail send workflow | mail_msg: msg_...2468; worker: supervisor-whmcs-worker-1 | queue_probe: 4f2d2d8a; ticket: 88 | Pass | test mailbox purged and probe jobs cleared | ops 2026-07-06 04:00 PKT | Worker, cron, and mail passed. |
| backup-restore-offsite-retention | `AUD-036`, `AUD-043` | staging-billing | deploy:verify-backup-restore --restore-database=aud043_restore_staging --keep-backup | backup: aud043-staging-20260706.zip sha256: abc123def456 | restore_db: aud043_restore_staging; release_ticket: REL-2026-07-06 | Pass | restore database dropped after verification and backup retained offsite | ops 2026-07-06 04:20 PKT | Offsite retention confirmed. |
| rollback-rehearsal | `AUD-036` | staging-billing | deploy previous release artifact and restore env snapshot | release_artifact: build-20260706-prev | release_ticket: REL-2026-07-06 | Pass | rollback completed, smoke passed, forward artifact redeployed | ops 2026-07-06 04:45 PKT | Rollback rehearsal passed. |
MARKDOWN;
    }
}
