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
| 2026-06-28 02:40:43 PKT | AUD-004 | `app/Services/ProvisioningService.php`, `app/Http/Controllers/Client/InvoiceController.php`, `app/Console/Commands/DailyAutomation.php`, `app/Http/Controllers/Admin/CancellationController.php`, `tests/Unit/ProvisioningServiceTest.php`, `tests/Feature/ProvisioningServiceTest.php`, `AUDIT_REPORT.md`, `PROJECT_MEMORY.md`, `FIX_LOG.md`, `TESTING_CHECKLIST.md`, `ROADMAP.md` | Added a `ProvisioningService` adapter around `WhmProvisioningService`; replaced missing-class call paths; prevented local service status updates when provisioning returns `false`; added unit and feature regression tests. | The old `App\Services\ProvisioningService` class was missing and broke payment provisioning, scheduled automation injection, and admin cancellation processing. | `/usr/bin/php8.3 -l` on touched PHP files; `find app tests -type f -name '*.php' -print0 \| xargs -0 -n1 /usr/bin/php8.3 -l`; `/usr/bin/php8.3 artisan route:list --except-vendor`; `/usr/bin/php8.3 artisan test tests/Unit/ProvisioningServiceTest.php`; `/usr/bin/php8.3 artisan test tests/Feature/ProvisioningServiceTest.php`; `/opt/lampp/bin/php artisan test --filter=ProvisioningServiceTest` | Syntax, route list, and unit test passed. Feature test blocked before app code because `/usr/bin/php8.3` lacks `pdo_sqlite`; XAMPP PHP has SQLite but is PHP 8.2 and Composer blocks it because Laravel 13 requires PHP >= 8.3. | Pending | Keep AUD-004 In Progress until the feature test runs with PHP 8.3 SQLite support or a configured test DB. |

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
