# Fix Log

This file is the chronological repair history. Every future fix must reference an audit ID from `AUDIT_REPORT.md`.

Allowed status language:

- Planned
- Changed
- Tested
- Failed
- Verified
- Deferred

## Log

| Date/Time | Issue ID | Files Changed | What Changed | Why It Changed | Tests Run | Test Result | Git Commit Hash | Remaining Notes |
|---|---|---|---|---|---|---|---|---|
| 2026-06-28 02:32:48 PKT | TRACKING | `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md`, `.gitignore` | Created permanent audit tracking and continuation memory; tightened ignore rules for secrets, dependencies, generated files, DB snapshots, backups, uploads, logs, cache, and local test artifacts. | Required before applying any code fixes so future sessions can resume safely. | `git status --short`; `.gitignore` review | Pending commit at creation time | Pending | No application code changed. |
| 2026-06-28 02:40:43 PKT | AUD-004 | `app/Services/ProvisioningService.php`, `app/Http/Controllers/Client/InvoiceController.php`, `app/Console/Commands/DailyAutomation.php`, `app/Http/Controllers/Admin/CancellationController.php`, `tests/Unit/ProvisioningServiceTest.php`, `tests/Feature/ProvisioningServiceTest.php`, `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md` | Added a `ProvisioningService` adapter around `WhmProvisioningService`; replaced missing-class call paths; prevented local service status updates when provisioning returns `false`; added unit and feature regression tests. | The old `App\Services\ProvisioningService` class was missing and broke payment provisioning, scheduled automation injection, and admin cancellation processing. | `/usr/bin/php8.3 -l` on touched PHP files; `find app tests -type f -name '*.php' -print0 \| xargs -0 -n1 /usr/bin/php8.3 -l`; `/usr/bin/php8.3 artisan route:list --except-vendor`; `/usr/bin/php8.3 artisan test tests/Unit/ProvisioningServiceTest.php`; `/usr/bin/php8.3 artisan test tests/Feature/ProvisioningServiceTest.php`; `/opt/lampp/bin/php artisan test --filter=ProvisioningServiceTest` | Syntax, route list, and unit test passed. Feature test was initially blocked before app code because `/usr/bin/php8.3` lacks `pdo_sqlite`; later verified with disposable MySQL test database. | 28a0cc7 | See 2026-06-28 02:48:24 PKT AUD-004 verification row. |
| 2026-06-28 02:48:24 PKT | AUD-004 | `tests/Feature/ProvisioningServiceTest.php`, `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md` | Aligned the feature test fixture with the current migrated products schema and verified the payment provisioning regression under PHP 8.3 using disposable MySQL database `whmcs_test`. | The default SQLite test driver remains unavailable in `/usr/bin/php8.3`, but XAMPP MySQL provides an executable PHP 8.3 feature-test path. | `/usr/bin/php8.3 -l tests/Feature/ProvisioningServiceTest.php`; `DB_CONNECTION=mysql DB_DATABASE=whmcs_test DB_USERNAME=root DB_PASSWORD= DB_HOST=localhost DB_SOCKET=/opt/lampp/var/mysql/mysql.sock /usr/bin/php8.3 artisan test tests/Feature/ProvisioningServiceTest.php`; combined AUD-004/AUD-006 focused test command. | Tested; feature regression passed. | 7283eef | AUD-004 status updated to Tested. |
| 2026-06-28 02:48:24 PKT | AUD-006 | `app/Console/Commands/ProcessBillingAutomation.php`, `tests/Feature/ProcessBillingAutomationTest.php`, `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md` | Updated billing automation to use `ProvisioningService::suspendAccount()` instead of nonexistent `WhmProvisioningService::suspend()`; added success and failure command regressions. | The overdue suspension command could crash on a missing method and could not safely distinguish provisioning failure from success. | `/usr/bin/php8.3 -l app/Console/Commands/ProcessBillingAutomation.php`; `/usr/bin/php8.3 -l tests/Feature/ProcessBillingAutomationTest.php`; `/usr/bin/php8.3 artisan route:list --except-vendor`; `DB_CONNECTION=mysql DB_DATABASE=whmcs_test DB_USERNAME=root DB_PASSWORD= DB_HOST=localhost DB_SOCKET=/opt/lampp/var/mysql/mysql.sock /usr/bin/php8.3 artisan test tests/Feature/ProcessBillingAutomationTest.php`; combined AUD-004/AUD-006 focused test command. | Tested; both command regressions passed and local service status remains active when provisioning returns `false`. | 7283eef | AUD-006 status updated to Tested. |
| 2026-06-28 02:55:38 PKT | AUD-005 | `app/Console/Commands/DailyAutomation.php`, `tests/Feature/DailyAutomationTest.php`, `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md` | Added non-mutating `--dry-run` support to `whmcs:daily`; changed renewal invoice generation to current `invoices` plus `invoice_items.related_service_id` schema; prevented duplicate unpaid service invoices; added command regressions. | The scheduled daily command still used abandoned order/invoice columns and had no safe dry-run verification path. | `/usr/bin/php8.3 -l app/Console/Commands/DailyAutomation.php`; `/usr/bin/php8.3 -l tests/Feature/DailyAutomationTest.php`; `/usr/bin/php8.3 artisan route:list --except-vendor`; `/usr/bin/php8.3 artisan schedule:list`; `DB_CONNECTION=mysql DB_DATABASE=whmcs_test DB_USERNAME=root DB_PASSWORD= DB_HOST=localhost DB_SOCKET=/opt/lampp/var/mysql/mysql.sock /usr/bin/php8.3 artisan whmcs:daily --dry-run`; `DB_CONNECTION=mysql DB_DATABASE=whmcs_test DB_USERNAME=root DB_PASSWORD= DB_HOST=localhost DB_SOCKET=/opt/lampp/var/mysql/mysql.sock /usr/bin/php8.3 artisan test tests/Feature/DailyAutomationTest.php`; combined focused AUD-004/AUD-005/AUD-006 command tests. | Tested; dry-run, schedule listing, and focused command regressions passed. | a5efff0 | AUD-005 status updated to Tested; broader billing/termination policy remains outside this schema/runtime fix. |

## Required Entry Format For Future Fixes

When fixing an audit issue, append a new row with:

- Date/time
- Audit ID such as `AUD-004`
- Files changed
- What was changed
- Why it was changed
- Tests run
- Test result
- Git commit hash
- Remaining notes

Do not mark a fix as Tested or Verified unless the relevant commands pass.
