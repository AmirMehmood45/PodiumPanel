# Project Memory

Last updated: 2026-06-28 02:32:48 PKT

## What This App Is

This is a Laravel 13 / PHP 8.3 billing and hosting management application intended to provide WHMCS-like functionality: client area, admin area, products/services, invoices, recurring billing, payments, WHM/cPanel provisioning, domain management, support tickets, notifications, roles/permissions, cron automation, reports, backups, and fraud checks.

Workspace path: `/opt/lampp/htdocs/whmcs`  
User-provided run command: `cd /opt/lampp/htdocs/whmcs && /usr/bin/php8.3 artisan serve --port=8083`

## Current Architecture

- Backend: Laravel 13.
- Frontend: Blade templates with Alpine.js/Tailwind assets. No active React/Vue app found.
- Auth: Laravel Breeze-style auth plus Spatie Permissions and Sanctum.
- Database: `.env` points to MySQL database `whmcs` on `127.0.0.1:3306`.
- Queue/cache/session: database drivers configured in `.env`.
- Payments: Stripe/PayPal packages installed; Easypaisa/JazzCash code exists but is incomplete/orphaned.
- WHM/cPanel: `App\Services\WhmProvisioningService`.
- Domains: `App\Services\DomainRegistrationService`, mostly Namecheap-oriented with dummy fallback.
- Audit logs: OwenIt auditing package is present for selected models.
- Backups: Spatie backup configured and scheduled.
- Modules: `Modules/ExamplePlugin` is enabled and appears to be a starter/example module.

## Current Audit Status

Audit completed on 2026-06-28. Results are permanently tracked in `AUDIT_REPORT.md`.

Verdict: not production ready and not a WHMCS alternative today.

Current phase: **Phase 1 - Critical broken/orphaned code**.

Open findings: AUD-001 through AUD-038 are currently Pending or Needs Verification. No fixes have been applied yet.

## What Has Already Been Fixed

Nothing in application behavior has been fixed yet.

Tracking system created:

- `AUDIT_REPORT.md`
- `PROJECT_MEMORY.md`
- `FIX_LOG.md`
- `TESTING_CHECKLIST.md`
- `ROADMAP.md`
- `.gitignore` safety update

## What Must Not Be Touched Without Explicit Plan

- Production-like invoice, transaction, user, client service, server, domain, ticket, audit, and migration data.
- `.env` and any secrets.
- WHM/cPanel live servers or credentials.
- Registrar live domains, expiry dates, nameservers, DNS, contacts, privacy, and renewal settings.
- Payment gateway live credentials/webhooks.
- User-uploaded files, storage logs, backups, and generated cache files.
- Any unrelated code while fixing a single audit ID.

## Production Safety Rules

Before any future fix:

1. Read `PROJECT_MEMORY.md`.
2. Read `AUDIT_REPORT.md`.
3. Read `FIX_LOG.md`.
4. Read `TESTING_CHECKLIST.md`.
5. Pick exactly one audit ID.
6. Explain the fix plan first.
7. Apply only local scoped changes.
8. Run relevant tests/checks.
9. Update `AUDIT_REPORT.md`.
10. Update `PROJECT_MEMORY.md`.
11. Update `FIX_LOG.md`.
12. Commit with the audit ID in the commit message.
13. Report commit hash and next safe step.

Never mark an issue Fixed, Tested, or Verified unless tests/checks pass.

## Known Risky Areas

- `app/Http/Controllers/Client/InvoiceController.php`: mock payment path exposed to users.
- `app/Http/Controllers/Client/PaymentController.php`: orphaned gateway implementation and unsafe local gateway callbacks.
- `app/Console/Commands/DailyAutomation.php`: missing `ProvisioningService`, abandoned `order_id`/`amount` schema assumptions.
- `app/Console/Commands/ProcessBillingAutomation.php`: calls nonexistent `suspend()` method.
- `app/Services/WhmProvisioningService.php`: WHM TLS verification disabled; mock behavior for `mockhost`.
- `app/Services/DomainRegistrationService.php`: dummy registrar fallback simulates success.
- `app/Http/Controllers/Admin/DomainController.php`: renewal and Premium DNS can update local state without external confirmation.
- `app/Http/Controllers/Client/FundController.php` and dashboard code: `balance` vs `credit_balance` inconsistency.
- `app/Console/Commands/SyncTldPricing.php`: writes wrong TLD pricing column.
- `Modules/ExamplePlugin`, `fix_methods.php`, `find_orphans.php`, `test_view*.html`, `test_blade.php`: likely non-production artifacts.

## Commands To Run Before Fixes

Use the commands appropriate to the selected audit ID.

```bash
git status --short
/usr/bin/php8.3 artisan about
/usr/bin/php8.3 artisan route:list --except-vendor
/usr/bin/php8.3 artisan migrate:status
find app -type f -name '*.php' -print0 | xargs -0 -n1 /usr/bin/php8.3 -l
find database/migrations -type f -name '*.php' -print0 | xargs -0 -n1 /usr/bin/php8.3 -l
```

Database-dependent commands currently need MySQL available. During audit, MySQL connection to `127.0.0.1:3306` was refused.

## Commands To Run After Fixes

Baseline:

```bash
git diff --check
find app -type f -name '*.php' -print0 | xargs -0 -n1 /usr/bin/php8.3 -l
/usr/bin/php8.3 artisan route:list --except-vendor
/usr/bin/php8.3 artisan test
```

When migrations are touched:

```bash
/usr/bin/php8.3 artisan migrate:status
/usr/bin/php8.3 artisan migrate --pretend
```

When cron/queue/listeners are touched:

```bash
/usr/bin/php8.3 artisan schedule:list
/usr/bin/php8.3 artisan queue:work --once
```

When frontend/Blade assets are touched:

```bash
npm run build
```

## Next Recommended Task

Start with **AUD-004** or **AUD-005** only after confirming the desired first Phase 1 target.

Recommended first issue: **AUD-004 - replace missing `App\Services\ProvisioningService` references with a safe, tested provisioning abstraction or the existing `WhmProvisioningService`**.

Reason: the missing class breaks both payment/service activation and daily automation paths. It is a narrow Phase 1 integration repair before rebuilding payment correctness.

