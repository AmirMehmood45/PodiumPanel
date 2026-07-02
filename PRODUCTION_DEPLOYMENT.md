# Production Deployment Checks

Before enabling a commercial deployment, copy `.env.production.example`, replace every placeholder secret, review the CSP for the deployed frontend, and run:

```bash
/usr/bin/php8.3 artisan config:clear
/usr/bin/php8.3 artisan deploy:check-production
/usr/bin/php8.3 artisan migrate:status
/usr/bin/php8.3 artisan schedule:list
```

The deployment check must pass before traffic is routed to the app. It fails unsafe production settings including local environment mode, debug mode, non-HTTPS URLs, placeholder app keys, unencrypted or insecure session cookies, debug logging, synchronous queues, missing backup archive encryption, and an unreviewed or `unsafe-eval` CSP.

Production queue workers and the scheduler must be supervised outside PHP-FPM, for example with Supervisor or systemd. Backups must use a generated `BACKUP_ARCHIVE_PASSWORD`; store that password outside the application repository and include it in restore drills.

## Runtime Drills

Run these checks in staging with production-like services before launch, then repeat them after production deployment before routing customer traffic.

### Provider Credential Gate

Run the non-mutating provider credential gate before any staging write drills:

```bash
/usr/bin/php8.3 artisan deploy:validate-staging-providers
```

Missing credentials are reported as `PENDING external credentials`; this is not a pass. In CI or launch checklists, require credentials with a failing exit code for pending items:

```bash
/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials
```

After staging credentials are configured, run read-only provider checks:

```bash
/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials --run-read-checks
/usr/bin/php8.3 artisan whm:test
/usr/bin/php8.3 artisan tld:sync-pricing
```

These commands do not create hosting accounts, register domains, renew domains, or capture payments. Manual write drills below must use disposable staging accounts/domains and payment sandbox invoices only.

### Queue Worker

Use an asynchronous queue driver such as `database`, `redis`, or `sqs`; never launch production with `sync` or `null`.

```bash
/usr/bin/php8.3 artisan deploy:probe-queue --timeout=60
```

The command dispatches a harmless job and waits for an already-running worker to consume it. For a local smoke test where no external worker is supervised yet, process one job inline:

```bash
/usr/bin/php8.3 artisan deploy:probe-queue --run-worker-once --timeout=15
```

Production should pass without `--run-worker-once`; otherwise Supervisor/systemd, queue connection, cache sharing, or database/Redis connectivity is not ready.

### Backup And Restore

Create a DB-only backup to a drill-specific destination, inspect the archive, and restore it into a disposable database before relying on scheduled backups.

```bash
BACKUP_ARCHIVE_PASSWORD="${BACKUP_ARCHIVE_PASSWORD}" \
    /usr/bin/php8.3 artisan backup:run \
    --only-db \
    --only-to-disk=local \
    --destination-path=deployment-drills \
    --filename=deployment-db-only.zip \
    --disable-notifications

unzip -l storage/app/private/deployment-drills/deployment-db-only.zip
```

Restore into a new database, never over the live database:

```bash
/opt/lampp/bin/mysql --socket=/opt/lampp/var/mysql/mysql.sock -uroot \
    -e "DROP DATABASE IF EXISTS whmcs_restore_drill; CREATE DATABASE whmcs_restore_drill CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

/usr/bin/php8.3 -r '$zip = new ZipArchive(); $zip->open("storage/app/private/deployment-drills/deployment-db-only.zip"); $zip->setPassword(getenv("BACKUP_ARCHIVE_PASSWORD")); for ($i = 0; $i < $zip->numFiles; $i++) { $name = $zip->getNameIndex($i); if (str_starts_with($name, "db-dumps/") && str_ends_with($name, ".sql")) { echo $zip->getFromName($name); exit(0); } } exit(1);' \
    | /opt/lampp/bin/mysql --socket=/opt/lampp/var/mysql/mysql.sock -uroot whmcs_restore_drill

DB_DATABASE=whmcs_restore_drill DB_SOCKET=/opt/lampp/var/mysql/mysql.sock \
    /usr/bin/php8.3 artisan migrate:status
```

The encrypted archives use AES; use a compatible extraction tool or PHP `ZipArchive` as shown above. After the drill, remove the disposable database and drill archive.

### Staging Providers

Before production launch, verify provider behavior against non-production accounts:

- WHM/cPanel: `deploy:validate-staging-providers --require-credentials --run-read-checks`, `whm:test`, package list retrieval, create, suspend, unsuspend, SSO, and terminate on a disposable staging account.
- Registrar: domain availability/pricing sync, register or transfer in sandbox where available, renewal, nameserver update, DNS update, lock/privacy/contact writes, and failure handling.
- Payments: Stripe/PayPal/JazzCash callbacks with signed success, failed, duplicate, amount mismatch, and currency mismatch events.
- Queue/provider lifecycle: `deploy:probe-queue --timeout=60`, then verify paid invoice provisioning and paid overdue suspended-service restoration through the queued `InvoicePaid` listener.

Do not use live customer domains, live hosting accounts, or live payment credentials for these drills.
