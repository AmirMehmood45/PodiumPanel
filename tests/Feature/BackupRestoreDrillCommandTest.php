<?php

namespace Tests\Feature;

use Tests\TestCase;

class BackupRestoreDrillCommandTest extends TestCase
{
    public function test_backup_restore_drill_requires_backup_encryption(): void
    {
        config([
            'database.default' => 'mysql',
            'backup.backup.password' => null,
            'backup.backup.encryption' => 'none',
        ]);

        $this->artisan('deploy:verify-backup-restore', [
            '--restore-database' => 'aud043_restore_testing',
        ])
            ->expectsOutput('BACKUP_ARCHIVE_PASSWORD must be set before running the backup restore drill.')
            ->expectsOutput('Backup archive encryption must not be disabled before running the backup restore drill.')
            ->assertExitCode(1);
    }

    public function test_backup_restore_drill_rejects_unsafe_restore_database_names(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'whmcs',
            'backup.backup.password' => 'strong-backup-password',
            'backup.backup.encryption' => 'default',
        ]);

        $this->artisan('deploy:verify-backup-restore', [
            '--restore-database' => 'whmcs',
        ])
            ->expectsOutput('Restore database must use a disposable aud043_* or whmcs_restore_* name.')
            ->expectsOutput('Restore database must not match the configured application database.')
            ->assertExitCode(1);
    }

    public function test_backup_restore_drill_command_uses_encrypted_backup_and_disposable_restore_flow(): void
    {
        $source = file_get_contents(app_path('Console/Commands/VerifyBackupRestoreDrill.php'));

        $this->assertStringContainsString("'backup:run'", $source);
        $this->assertStringContainsString("'--only-db' => true", $source);
        $this->assertStringContainsString("'--only-to-disk' => 'local'", $source);
        $this->assertStringContainsString('new ZipArchive()', $source);
        $this->assertStringContainsString('setPassword', $source);
        $this->assertStringContainsString('extractTo', $source);
        $this->assertStringContainsString('CREATE DATABASE', $source);
        $this->assertStringContainsString('DROP DATABASE IF EXISTS', $source);
        $this->assertStringContainsString('new Process', $source);
        $this->assertStringContainsString('aud043_* or whmcs_restore_*', $source);
    }
}
