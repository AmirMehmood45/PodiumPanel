<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ValidateProductionConfiguration extends Command
{
    protected $signature = 'deploy:check-production';

    protected $description = 'Validate that production deployment security configuration is safe.';

    public function handle(): int
    {
        $failures = $this->failures();

        if ($failures === []) {
            $this->info('Production deployment configuration passed.');

            return Command::SUCCESS;
        }

        $this->error('Production deployment configuration is unsafe:');

        foreach ($failures as $failure) {
            $this->line(" - {$failure}");
        }

        return Command::FAILURE;
    }

    /**
     * @return list<string>
     */
    private function failures(): array
    {
        $failures = [];

        if (config('app.env') !== 'production') {
            $failures[] = 'APP_ENV must be production.';
        }

        if (config('app.debug') !== false) {
            $failures[] = 'APP_DEBUG must be false.';
        }

        $appUrl = (string) config('app.url');
        if (! Str::startsWith($appUrl, 'https://') || Str::contains($appUrl, ['localhost', '127.0.0.1'])) {
            $failures[] = 'APP_URL must be a real HTTPS URL.';
        }

        $appKey = (string) config('app.key');
        if ($appKey === '' || Str::contains(Str::lower($appKey), ['change_me', 'replace', 'generate'])) {
            $failures[] = 'APP_KEY must be generated and non-placeholder.';
        }

        if (config('session.encrypt') !== true) {
            $failures[] = 'SESSION_ENCRYPT must be true.';
        }

        if (config('session.secure') !== true) {
            $failures[] = 'SESSION_SECURE_COOKIE must be true.';
        }

        if (config('session.http_only') !== true) {
            $failures[] = 'SESSION_HTTP_ONLY must be true.';
        }

        if (! in_array(config('session.same_site'), ['lax', 'strict'], true)) {
            $failures[] = 'SESSION_SAME_SITE must be lax or strict.';
        }

        $logLevels = $this->activeLogLevels();
        if ($logLevels === [] || in_array('debug', $logLevels, true)) {
            $failures[] = 'Production log channels must not use debug level.';
        }

        if (in_array(config('queue.default'), ['sync', 'null'], true)) {
            $failures[] = 'QUEUE_CONNECTION must use an asynchronous production queue driver.';
        }

        if (! filled(config('backup.backup.password'))) {
            $failures[] = 'BACKUP_ARCHIVE_PASSWORD must be set.';
        }

        if (config('backup.backup.encryption') === 'none') {
            $failures[] = 'Backup archive encryption must not be disabled.';
        }

        $csp = (string) config('security.headers.content_security_policy');
        if ($csp === '' || Str::contains($csp, 'unsafe-eval')) {
            $failures[] = 'SECURITY_CSP must be set and must not allow unsafe-eval.';
        }

        $scriptSource = $this->cspDirective($csp, 'script-src');
        if ($scriptSource === '' || Str::contains($scriptSource, "'unsafe-inline'")) {
            $failures[] = 'SECURITY_CSP script-src must be present and must not allow unsafe-inline.';
        }

        if (Str::contains($scriptSource, 'cdn.jsdelivr.net')) {
            $failures[] = 'SECURITY_CSP script-src must not allow the stale jsDelivr Chart.js host.';
        }

        if (config('security.headers.content_security_policy_reviewed') !== true) {
            $failures[] = 'SECURITY_CSP_REVIEWED must be true after CSP review.';
        }

        return $failures;
    }

    /**
     * @return list<string>
     */
    private function activeLogLevels(): array
    {
        $channels = Arr::wrap(config('logging.default'));
        $levels = [];

        foreach ($channels as $channel) {
            foreach ($this->levelsForChannel($channel) as $level) {
                $levels[] = $level;
            }
        }

        return array_values(array_unique(array_filter($levels)));
    }

    private function cspDirective(string $csp, string $name): string
    {
        foreach (explode(';', $csp) as $directive) {
            $directive = trim($directive);

            if (Str::startsWith($directive, "{$name} ")) {
                return $directive;
            }
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private function levelsForChannel(string $channel): array
    {
        $config = config("logging.channels.{$channel}", []);

        if (($config['driver'] ?? null) === 'stack') {
            return collect($config['channels'] ?? [])
                ->flatMap(fn (string $stackChannel): array => $this->levelsForChannel($stackChannel))
                ->all();
        }

        return isset($config['level']) ? [(string) $config['level']] : [];
    }
}
