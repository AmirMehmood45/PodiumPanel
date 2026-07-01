<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionConfigurationCheckTest extends TestCase
{
    public function test_production_deployment_check_fails_unsafe_defaults(): void
    {
        config([
            'app.env' => 'local',
            'app.debug' => true,
            'app.url' => 'http://localhost',
            'app.key' => '',
            'session.encrypt' => false,
            'session.secure' => false,
            'session.http_only' => false,
            'session.same_site' => null,
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['single'],
            'logging.channels.single.level' => 'debug',
            'queue.default' => 'sync',
            'backup.backup.password' => null,
            'backup.backup.encryption' => 'none',
            'security.headers.content_security_policy' => "default-src 'self'; script-src 'self' 'unsafe-eval';",
            'security.headers.content_security_policy_reviewed' => false,
        ]);

        $this->artisan('deploy:check-production')
            ->expectsOutputToContain('APP_ENV must be production.')
            ->expectsOutputToContain('APP_DEBUG must be false.')
            ->expectsOutputToContain('SESSION_ENCRYPT must be true.')
            ->expectsOutputToContain('SECURITY_CSP must be set and must not allow unsafe-eval.')
            ->assertExitCode(1);
    }

    public function test_production_deployment_check_passes_safe_configuration(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://billing.example.com',
            'app.key' => 'base64:abcdefghijklmnopqrstuvwxyz1234567890ABCDE=',
            'session.encrypt' => true,
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['single'],
            'logging.channels.single.level' => 'warning',
            'queue.default' => 'database',
            'backup.backup.password' => 'strong-backup-password',
            'backup.backup.encryption' => 'default',
            'security.headers.content_security_policy' => "default-src 'self'; script-src 'self'; object-src 'none';",
            'security.headers.content_security_policy_reviewed' => true,
        ]);

        $this->artisan('deploy:check-production')
            ->expectsOutput('Production deployment configuration passed.')
            ->assertExitCode(0);
    }
}
