<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class VerifyBackupRestoreDrill extends Command
{
    protected $signature = 'deploy:verify-backup-restore
        {--restore-database= : Disposable MySQL database to create and restore into}
        {--backup-filename= : Backup ZIP filename to create}
        {--destination-path=aud043-backup-restore-drills : Local backup destination path}
        {--mysql-binary= : mysql client binary; defaults to PATH lookup}
        {--keep-restore-database : Leave the disposable restore database in place}
        {--keep-backup : Leave the generated backup archive in place}';

    protected $description = 'Create an encrypted DB backup, restore it into a disposable database, and verify the restored schema.';

    public function handle(): int
    {
        $failures = $this->preflightFailures();

        if ($failures !== []) {
            foreach ($failures as $failure) {
                $this->error($failure);
            }

            return Command::FAILURE;
        }

        $restoreDatabase = $this->restoreDatabaseName();
        $filename = $this->backupFilename();
        $destinationPath = trim((string) $this->option('destination-path'), '/');
        $archivePath = Storage::disk('local')->path($destinationPath.'/'.$filename);
        $extractPath = storage_path('app/backup-restore-drills/'.pathinfo($filename, PATHINFO_FILENAME));
        $createdRestoreDatabase = false;

        try {
            $this->createEncryptedBackup($filename, $destinationPath);
            $this->assertFileExists($archivePath);

            $checksum = hash_file('sha256', $archivePath);
            $dumpPath = $this->extractSqlDump($archivePath, $extractPath);

            $this->createRestoreDatabase($restoreDatabase);
            $createdRestoreDatabase = true;
            $this->restoreDump($dumpPath, $restoreDatabase);

            [$tableCount, $migrationCount] = $this->restoredCounts($restoreDatabase);

            if ($tableCount < 1 || $migrationCount < 1) {
                $this->error('Restored database did not contain expected application tables and migrations.');

                return Command::FAILURE;
            }

            $this->info('Backup restore drill completed.');
            $this->line("Backup archive: {$archivePath}");
            $this->line("Restore database: {$restoreDatabase}");
            $this->line("Checksum SHA256: {$checksum}");
            $this->line("Restored tables: {$tableCount}");
            $this->line("Restored migrations: {$migrationCount}");

            return Command::SUCCESS;
        } finally {
            if ($createdRestoreDatabase && ! $this->option('keep-restore-database')) {
                $this->dropRestoreDatabase($restoreDatabase);
            }

            File::deleteDirectory($extractPath);

            if (! $this->option('keep-backup')) {
                File::delete($archivePath);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function preflightFailures(): array
    {
        $failures = [];

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $failures[] = 'Backup restore drill currently supports MySQL/MariaDB connections only.';
        }

        if (! filled(config('backup.backup.password'))) {
            $failures[] = 'BACKUP_ARCHIVE_PASSWORD must be set before running the backup restore drill.';
        }

        if (config('backup.backup.encryption') === 'none') {
            $failures[] = 'Backup archive encryption must not be disabled before running the backup restore drill.';
        }

        $restoreDatabase = $this->restoreDatabaseName();
        if (! preg_match('/^(aud043|whmcs_restore)_[a-z0-9_]{6,50}$/i', $restoreDatabase)) {
            $failures[] = 'Restore database must use a disposable aud043_* or whmcs_restore_* name.';
        }

        if (strcasecmp($restoreDatabase, (string) config('database.connections.'.config('database.default').'.database')) === 0) {
            $failures[] = 'Restore database must not match the configured application database.';
        }

        return $failures;
    }

    private function restoreDatabaseName(): string
    {
        return (string) ($this->option('restore-database') ?: 'aud043_restore_'.now()->format('Ymd_His'));
    }

    private function backupFilename(): string
    {
        $filename = (string) ($this->option('backup-filename') ?: 'aud043-backup-restore-'.now()->format('Ymd-His').'.zip');

        return Str::endsWith($filename, '.zip') ? $filename : "{$filename}.zip";
    }

    private function createEncryptedBackup(string $filename, string $destinationPath): void
    {
        $exitCode = $this->call('backup:run', [
            '--only-db' => true,
            '--only-to-disk' => 'local',
            '--destination-path' => $destinationPath,
            '--filename' => $filename,
            '--disable-notifications' => true,
        ]);

        if ($exitCode !== Command::SUCCESS) {
            throw new \RuntimeException('Encrypted DB backup command failed.');
        }
    }

    private function assertFileExists(string $path): void
    {
        if (! File::isFile($path)) {
            throw new \RuntimeException("Expected backup archive was not created at [{$path}].");
        }
    }

    private function extractSqlDump(string $archivePath, string $extractPath): string
    {
        File::ensureDirectoryExists($extractPath);

        $zip = new ZipArchive();
        $opened = $zip->open($archivePath);

        if ($opened !== true) {
            throw new \RuntimeException("Could not open backup archive [{$archivePath}].");
        }

        $zip->setPassword((string) config('backup.backup.password'));

        $dumpEntry = null;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = (string) $zip->getNameIndex($index);

            if (Str::endsWith($name, '.sql')) {
                $dumpEntry = $name;
                break;
            }
        }

        if ($dumpEntry === null) {
            $zip->close();
            throw new \RuntimeException('Backup archive does not contain a SQL dump.');
        }

        if (! $zip->extractTo($extractPath, [$dumpEntry])) {
            $zip->close();
            throw new \RuntimeException('Could not extract SQL dump from encrypted backup archive.');
        }

        $zip->close();

        $dumpPath = $extractPath.DIRECTORY_SEPARATOR.$dumpEntry;
        if (! File::isFile($dumpPath)) {
            throw new \RuntimeException("Extracted SQL dump was not found at [{$dumpPath}].");
        }

        return $dumpPath;
    }

    private function createRestoreDatabase(string $database): void
    {
        if ($this->databaseExists($database)) {
            throw new \RuntimeException("Disposable restore database [{$database}] already exists.");
        }

        DB::statement(sprintf(
            'CREATE DATABASE %s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            $this->quoteIdentifier($database)
        ));
    }

    private function restoreDump(string $dumpPath, string $database): void
    {
        $defaultsPath = $this->writeMysqlDefaultsFile();
        $input = fopen($dumpPath, 'r');

        try {
            $process = new Process([
                $this->mysqlBinary(),
                "--defaults-extra-file={$defaultsPath}",
                $database,
            ]);
            $process->setInput($input);
            $process->setTimeout(null);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'mysql restore command failed.');
            }
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }

            File::delete($defaultsPath);
        }
    }

    /**
     * @return array{0:int,1:int}
     */
    private function restoredCounts(string $database): array
    {
        config()->set('database.connections.aud043_restore', array_merge(
            config('database.connections.'.config('database.default')),
            ['database' => $database],
        ));

        DB::purge('aud043_restore');

        $tableCount = (int) DB::connection('aud043_restore')
            ->selectOne('select count(*) as aggregate from information_schema.tables where table_schema = ?', [$database])
            ->aggregate;

        $migrationCount = (int) DB::connection('aud043_restore')->table('migrations')->count();

        DB::disconnect('aud043_restore');

        return [$tableCount, $migrationCount];
    }

    private function databaseExists(string $database): bool
    {
        return DB::selectOne('select schema_name from information_schema.schemata where schema_name = ?', [$database]) !== null;
    }

    private function dropRestoreDatabase(string $database): void
    {
        DB::statement(sprintf('DROP DATABASE IF EXISTS %s', $this->quoteIdentifier($database)));
    }

    private function writeMysqlDefaultsFile(): string
    {
        $connection = config('database.connections.'.config('database.default'));
        $path = storage_path('app/backup-restore-drills/mysql-client-'.Str::uuid().'.cnf');

        File::ensureDirectoryExists(dirname($path));

        $lines = [
            '[client]',
            'user='.$this->defaultsValue((string) ($connection['username'] ?? '')),
            'password='.$this->defaultsValue((string) ($connection['password'] ?? '')),
        ];

        if (filled($connection['unix_socket'] ?? null)) {
            $lines[] = 'socket='.$this->defaultsValue((string) $connection['unix_socket']);
        } else {
            $lines[] = 'host='.$this->defaultsValue((string) ($connection['host'] ?? '127.0.0.1'));
            $lines[] = 'port='.$this->defaultsValue((string) ($connection['port'] ?? '3306'));
        }

        File::put($path, implode(PHP_EOL, $lines).PHP_EOL);
        @chmod($path, 0600);

        return $path;
    }

    private function defaultsValue(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    private function mysqlBinary(): string
    {
        return (string) ($this->option('mysql-binary') ?: 'mysql');
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
