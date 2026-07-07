<?php

namespace App\Console\Commands;

use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ValidateStagingEvidence extends Command
{
    protected $signature = 'deploy:validate-staging-evidence
        {--evidence-log=docs/STAGING_EVIDENCE_LOG.md : Markdown evidence log to validate}';

    protected $description = 'Validate that required external staging launch evidence has been recorded.';

    private const REQUIRED_EVIDENCE = [
        'production-runtime' => [
            'label' => 'Production runtime confirmation',
            'audits' => ['AUD-003', 'AUD-036'],
            'evidence' => [
                'command/workflow' => ['php'],
                'provider record' => ['host:', 'php-fpm'],
                'local record' => ['release_ticket:'],
                'rollback' => ['rollback'],
            ],
        ],
        'provider-read-checks' => [
            'label' => 'Provider credentials and read checks',
            'audits' => ['AUD-002', 'AUD-036'],
            'evidence' => [
                'command/workflow' => ['deploy:validate-staging-providers', '--require-credentials', '--run-read-checks'],
                'provider record' => ['whm:', 'namecheap', 'stripe:', 'paypal:', 'jazzcash:'],
                'local record' => ['release_ticket:'],
                'rollback' => ['read checks'],
            ],
        ],
        'whm-write-drill' => [
            'label' => 'WHM/cPanel write drill',
            'audits' => ['AUD-019', 'AUD-039'],
            'evidence' => [
                'command/workflow' => ['whm'],
                'provider record' => ['whm-acct:'],
                'local record' => ['module_action:'],
                'rollback' => ['terminated'],
            ],
        ],
        'registrar-write-drill' => [
            'label' => 'Registrar write drill',
            'audits' => ['AUD-014', 'AUD-015', 'AUD-016', 'AUD-017', 'AUD-040'],
            'evidence' => [
                'command/workflow' => ['register', 'renew', 'transfer', 'dns'],
                'provider record' => ['namecheap-order:', 'domain:'],
                'local record' => ['domain:'],
                'rollback' => ['cleanup'],
            ],
        ],
        'payment-settlement-drill' => [
            'label' => 'Payment, webhook, refund, and settlement drill',
            'audits' => ['AUD-009', 'AUD-012', 'AUD-041', 'AUD-048'],
            'evidence' => [
                'command/workflow' => ['checkout', 'webhook', 'refund', 'settlement'],
                'provider record' => ['stripe_pi:', 'paypal_capture:', 'jazzcash_tx:'],
                'local record' => ['invoice:', 'ledger_export:'],
                'rollback' => ['refunds'],
            ],
        ],
        'queue-scheduler-mail' => [
            'label' => 'Queue, scheduler, and mail delivery drill',
            'audits' => ['AUD-013', 'AUD-027', 'AUD-042'],
            'evidence' => [
                'command/workflow' => ['deploy:probe-queue', 'schedule:run', 'mail'],
                'provider record' => ['mail_msg:', 'worker:'],
                'local record' => ['queue_probe:', 'ticket:'],
                'rollback' => ['purged'],
            ],
        ],
        'backup-restore-offsite-retention' => [
            'label' => 'Staging backup, restore, offsite, and retention drill',
            'audits' => ['AUD-036', 'AUD-043'],
            'evidence' => [
                'command/workflow' => ['deploy:verify-backup-restore', '--restore-database='],
                'provider record' => ['backup:', 'sha256:'],
                'local record' => ['restore_db:'],
                'rollback' => ['offsite'],
            ],
        ],
        'rollback-rehearsal' => [
            'label' => 'Rollback rehearsal',
            'audits' => ['AUD-036'],
            'evidence' => [
                'command/workflow' => ['deploy', 'release artifact'],
                'provider record' => ['release_artifact:'],
                'local record' => ['release_ticket:'],
                'rollback' => ['rollback', 'smoke'],
            ],
        ],
    ];

    private const REQUIRED_COLUMNS = [
        'evidence key',
        'audit ids',
        'environment',
        'command/workflow',
        'provider record',
        'local record',
        'result',
        'rollback',
        'owner/date',
    ];

    private const EVIDENCE_FIELDS = [
        'environment',
        'command/workflow',
        'provider record',
        'local record',
        'rollback',
        'owner/date',
    ];

    private const SECRET_PATTERNS = [
        '/\b(?:sk|rk)_(?:live|test)_[A-Za-z0-9]{8,}\b/',
        '/\bwhsec_[A-Za-z0-9]{8,}\b/',
        '/-----BEGIN (?:RSA |EC |OPENSSH |PGP )?PRIVATE KEY-----/',
        '/\b(?:api[_ -]?key|secret|client[_ -]?secret|password|passwd|token|integrity[_ -]?salt|webhook[_ -]?secret|backup[_ -]?password)\b\s*[:=]\s*(?!redacted\b|masked\b|removed\b|omitted\b|not stored\b|x{4,}\b|\*{4,}\b|\.{3}|<redacted>)[^\s;|,]{6,}/i',
        '/\b[A-Z0-9_]*(?:API_KEY|SECRET|CLIENT_SECRET|PASSWORD|PASSWD|TOKEN|INTEGRITY_SALT|WEBHOOK_SECRET|BACKUP_PASSWORD)\b\s*[:=]\s*(?!redacted\b|masked\b|removed\b|omitted\b|not stored\b|x{4,}\b|\*{4,}\b|\.{3}|<redacted>)[^\s;|,]{6,}/i',
    ];

    /**
     * @var list<string>
     */
    private array $failures = [];

    public function handle(): int
    {
        $this->info('Staging launch evidence validation');

        $path = $this->evidenceLogPath();

        if (! File::exists($path)) {
            $this->error('Evidence log is missing: '.Str::after($path, base_path().DIRECTORY_SEPARATOR));

            return Command::FAILURE;
        }

        $rows = $this->parseEvidenceRows(File::get($path));

        if ($rows === []) {
            $this->error('Evidence log does not contain a valid launch evidence table.');

            return Command::FAILURE;
        }

        foreach (self::REQUIRED_EVIDENCE as $key => $definition) {
            $this->validateRequiredEvidence($key, $definition, $rows[$key] ?? null);
        }

        if ($this->failures !== []) {
            $this->error('Staging evidence is incomplete:');

            foreach ($this->failures as $failure) {
                $this->line(" - {$failure}");
            }

            return Command::FAILURE;
        }

        $this->info('All required external staging evidence rows are complete.');

        return Command::SUCCESS;
    }

    private function evidenceLogPath(): string
    {
        $path = (string) $this->option('evidence-log');

        return Str::startsWith($path, DIRECTORY_SEPARATOR)
            ? $path
            : base_path($path);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function parseEvidenceRows(string $contents): array
    {
        $headers = null;
        $rows = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            $line = trim($line);

            if (! Str::startsWith($line, '|')) {
                continue;
            }

            $cells = array_map('trim', explode('|', trim($line, '|')));

            if ($cells === [] || $this->isSeparatorRow($cells)) {
                continue;
            }

            $normalized = array_map(fn (string $cell): string => Str::lower($cell), $cells);

            if ($headers === null && in_array('evidence key', $normalized, true)) {
                $headers = $normalized;
                $this->validateHeaders($headers);
                continue;
            }

            if ($headers === null || count($cells) < count($headers)) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $cells[$index] ?? '';
            }

            $key = Str::lower($row['evidence key'] ?? '');

            if ($key !== '') {
                $this->validateNoSensitiveEvidence($key, $row);

                if (array_key_exists($key, $rows)) {
                    $this->failures[] = "Evidence table contains duplicate evidence row [{$key}].";
                    continue;
                }

                $rows[$key] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, string> $row
     */
    private function validateNoSensitiveEvidence(string $key, array $row): void
    {
        foreach ($row as $field => $value) {
            if ($this->containsSensitiveEvidence($value)) {
                $this->failures[] = "{$key}: {$field} contains unredacted secret-like evidence; store only redacted identifiers.";
            }
        }
    }

    private function containsSensitiveEvidence(string $value): bool
    {
        foreach (self::SECRET_PATTERNS as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return $this->containsLikelyPaymentCard($value);
    }

    private function containsLikelyPaymentCard(string $value): bool
    {
        if (preg_match_all('/\b(?:\d[ -]?){13,19}\b/', $value, $matches) === 0) {
            return false;
        }

        foreach ($matches[0] as $match) {
            $digits = preg_replace('/\D/', '', $match) ?? '';

            if (strlen($digits) >= 13 && strlen($digits) <= 19 && $this->passesLuhn($digits)) {
                return true;
            }
        }

        return false;
    }

    private function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $double = false;

        for ($index = strlen($digits) - 1; $index >= 0; $index--) {
            $value = (int) $digits[$index];

            if ($double) {
                $value *= 2;

                if ($value > 9) {
                    $value -= 9;
                }
            }

            $sum += $value;
            $double = ! $double;
        }

        return $sum > 0 && $sum % 10 === 0;
    }

    /**
     * @param list<string> $headers
     */
    private function validateHeaders(array $headers): void
    {
        foreach (self::REQUIRED_COLUMNS as $column) {
            if (! in_array($column, $headers, true)) {
                $this->failures[] = "Evidence table is missing required column [{$column}].";
            }
        }
    }

    /**
     * @param list<string> $cells
     */
    private function isSeparatorRow(array $cells): bool
    {
        return collect($cells)->every(fn (string $cell): bool => preg_match('/^:?-{3,}:?$/', $cell) === 1);
    }

    /**
     * @param array{label: string, audits: list<string>, evidence: array<string, list<string>>} $definition
     * @param array<string, string>|null $row
     */
    private function validateRequiredEvidence(string $key, array $definition, ?array $row): void
    {
        if ($row === null) {
            $this->failures[] = "{$key}: missing evidence row for {$definition['label']}.";
            return;
        }

        $label = "{$key} ({$definition['label']})";

        if (Str::lower($row['result'] ?? '') !== 'pass') {
            $this->failures[] = "{$label}: result must be Pass.";
        }

        foreach ($definition['audits'] as $auditId) {
            if (! Str::contains($row['audit ids'] ?? '', $auditId)) {
                $this->failures[] = "{$label}: audit IDs must include {$auditId}.";
            }
        }

        $placeholderFields = [];

        foreach (self::EVIDENCE_FIELDS as $field) {
            if ($this->isPlaceholder($row[$field] ?? '')) {
                $this->failures[] = "{$label}: {$field} must contain concrete redacted evidence.";
                $placeholderFields[] = $field;
            }
        }

        foreach ($definition['evidence'] as $field => $requiredFragments) {
            if (in_array($field, $placeholderFields, true)) {
                continue;
            }

            $this->validateRequiredFragments($label, $field, $row[$field] ?? '', $requiredFragments);
        }

        if (! in_array('owner/date', $placeholderFields, true)) {
            $this->validateOwnerDate($label, $row['owner/date'] ?? '');
        }
    }

    /**
     * @param list<string> $requiredFragments
     */
    private function validateRequiredFragments(string $label, string $field, string $value, array $requiredFragments): void
    {
        $normalized = Str::lower($value);
        $missing = [];

        foreach ($requiredFragments as $fragment) {
            if (! Str::contains($normalized, Str::lower($fragment))) {
                $missing[] = $fragment;
            }
        }

        if ($missing !== []) {
            $this->failures[] = "{$label}: {$field} must include ".implode(', ', $missing).'.';
        }
    }

    private function validateOwnerDate(string $label, string $value): void
    {
        if (preg_match('/\b(20\d{2}-\d{2}-\d{2})\b/', $value, $matches) !== 1) {
            $this->failures[] = "{$label}: owner/date must include an ISO date (YYYY-MM-DD).";
            return;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $matches[1]);

        if (! $date || $date->format('Y-m-d') !== $matches[1]) {
            $this->failures[] = "{$label}: owner/date must include a valid ISO calendar date.";
        }
    }

    private function isPlaceholder(string $value): bool
    {
        $value = trim(strip_tags($value));

        if ($value === '') {
            return true;
        }

        $normalized = Str::lower($value);

        if (in_array($normalized, ['pending', 'blocked', 'tbd', 'todo', 'placeholder', 'n/a', 'na', 'none', '-'], true)) {
            return true;
        }

        return Str::contains($normalized, ['pending external', 'replace me', 'redacted-example', 'example only']);
    }
}
