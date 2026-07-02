# Testing Checklist

Use this checklist before and after every future audit-ID fix.

## Pre-Fix Checks

- [ ] Read `PROJECT_MEMORY.md`.
- [ ] Read `AUDIT_REPORT.md`.
- [ ] Read `FIX_LOG.md`.
- [ ] Pick one audit ID only.
- [ ] Confirm no unrelated files are being changed.
- [ ] Run `git status --short`.
- [ ] Confirm `.env` and secrets are not staged.
- [ ] Confirm the fix does not touch production data directly.
- [ ] If database changes are planned, take a database backup first.

## Local Test Commands

```bash
git status --short
git diff --check
find app -type f -name '*.php' -print0 | xargs -0 -n1 /usr/bin/php8.3 -l
find database/migrations -type f -name '*.php' -print0 | xargs -0 -n1 /usr/bin/php8.3 -l
/usr/bin/php8.3 artisan route:list --except-vendor
/usr/bin/php8.3 artisan test
```

## Database / Migration Checks

- [ ] Run `/usr/bin/php8.3 artisan migrate:status`.
- [ ] Run `/usr/bin/php8.3 artisan migrate --pretend` before new migrations.
- [ ] Verify migration `down()` methods do not corrupt schema.
- [ ] Check nullable/default values for existing production rows.
- [ ] Avoid destructive migrations without backup and written rollback plan.
- [ ] For financial tables, verify totals before and after migration.

## Billing Checks

- [x] Create unpaid invoice.
- [x] Attempt unauthorized invoice access.
- [x] Start payment flow without marking invoice paid prematurely.
- [x] Verify successful payment creates one transaction.
- [x] Verify successful bulk payment creates one transaction and paid event per invoice.
- [x] Verify duplicate callback does not duplicate transaction or event.
- [x] Verify failed/cancelled payment keeps invoice unpaid.
- [x] Verify `paid_at` is set only when payment is verified.
- [ ] Verify invoice totals equal item totals plus tax/discount/credit rules.
- [x] Verify reports include paid invoices correctly.

## WHM / cPanel Checks

- [ ] Use staging/mock WHM only unless explicit production approval exists.
- [ ] Verify server token decrypts.
- [ ] Verify package list retrieval.
- [ ] Verify create account with valid product/package.
- [ ] Verify suspend account.
- [ ] Verify unsuspend account.
- [ ] Verify terminate account requires explicit confirmation.
- [x] Verify SSO redirect for active service.
- [ ] Verify WHM failures do not falsely update local service state.
- [ ] Verify all WHM lifecycle actions are audit logged.

## Client-Area Checks

- [ ] Dashboard loads for main client.
- [ ] Dashboard loads for sub-account with correct permissions.
- [ ] Service list/show/order flow works.
- [ ] Free service order redirects correctly.
- [ ] Invoice list/show/print/download behavior works.
- [ ] Ticket create/reply/close behavior works.
- [ ] Domain search/order/DNS pages work.
- [x] Add funds flow updates the correct ledger.
- [ ] Navigation links resolve to existing routes.

## Admin-Area Checks

- [x] Admin dashboard loads.
- [ ] Client list/show/export works.
- [ ] Product create/edit/delete works.
- [ ] Server create/edit/sync/cPHulk pages work.
- [ ] Invoice index/show/export/PDF/status update works.
- [ ] Ticket index/show/reply/bulk actions work.
- [ ] Domain index/show/register/transfer/renew/DNS/contact actions work.
- [ ] Settings/email templates/IP access pages work for authorized roles.
- [ ] Unauthorized staff role cannot access restricted actions.

## Cron / Automation Checks

- [ ] Run `/usr/bin/php8.3 artisan schedule:list`.
- [ ] Run billing command in dry-run/test mode when available.
- [ ] Verify recurring invoice generation does not duplicate existing unpaid invoices.
- [ ] Verify late fees apply once.
- [ ] Verify overdue suspension uses correct service and invoice.
- [ ] Verify termination rules do not run without explicit policy.
- [ ] Verify domain renewal alerts do not renew without payment policy.
- [ ] Run queue worker once for queued listeners: `/usr/bin/php8.3 artisan queue:work --once`.
- [ ] Run deployment queue probe against the supervised worker: `/usr/bin/php8.3 artisan deploy:probe-queue --timeout=60`.
- [ ] Run DB-only backup and restore into a disposable database before production launch.

## Security Checks

- [ ] Confirm `.env`, tokens, logs, backups, and uploads are not staged.
- [ ] Confirm payment callbacks validate signatures/hashes.
- [ ] Confirm admin actions require auth, role/permission, CSRF, and audit logs.
- [ ] Confirm client resources enforce owner checks.
- [ ] Confirm file uploads validate size/type and store safely.
- [ ] Confirm WHM API TLS verification is not disabled in production.
- [ ] Confirm rate limits apply to login and API routes.
- [ ] Confirm errors do not expose secrets.

## Post-Fix Verification

- [ ] Update issue status in `AUDIT_REPORT.md`.
- [ ] Update `PROJECT_MEMORY.md` current phase and next task.
- [ ] Append entry to `FIX_LOG.md`.
- [ ] Run relevant tests and record exact commands.
- [ ] Commit with audit ID in message.
- [ ] Record commit hash in `FIX_LOG.md`.
- [ ] Report remaining risk and next safe step.


## Final Coverage Verification Checks Added 2026-06-30

- [x] AUD-039: Assert no registered production route returns `501` or placeholder `Not implemented` for normal web/admin/client/API actions.
- [x] AUD-040: Assert stored-payment auto-capture does not mark an invoice paid unless a gateway charge/capture is verified.
- [x] AUD-041: Assert scheduled domain renewal alerts do not renew domains before verified payment or explicit prepaid-credit policy.
- [x] AUD-042: Assert registrar DNS/contact/privacy/nameserver writes fail closed outside local/testing when credentials are dummy/missing.
- [x] AUD-043: Assert public API routes return stable JSON contracts or are not published.
- [x] AUD-044: Assert `composer audit --no-interaction` reports no dependency advisories.
- [x] AUD-045: Assert bulk account-credit invoice payment uses the same paid lifecycle as verified gateway payments, including listener side effects and duplicate-submit protection.
- [x] AUD-046: Assert scheduled commands use overlap/single-server safeguards where applicable and process large datasets in chunks or queued jobs.
- [x] AUD-047: Assert production deployment configuration fails unsafe defaults such as debug mode, local environment, unencrypted sessions, insecure cookies, debug logs, and missing backup encryption.

## Final WHMCS Readiness Review Checks Added 2026-07-02

- [x] BLOCKER-001: Paying an overdue suspended service invoice must restore the service through the queued `InvoicePaid` listener without calling a nonexistent WHM method.
- [ ] BLOCKER-002: Staging-provider validation must pass with non-production WHM/cPanel, registrar, and payment credentials.
- [x] BLOCKER-003: Admin server-level cPHulk write actions must report success only when WHM API response metadata confirms success.
- [ ] BLOCKER-004: Registrar registration must not send placeholder registrant/admin/tech/billing contact data to the provider; use validated real contact data or disable live registrar registration.
- [x] GAP-001 through GAP-020: Business/commercial feature gaps must be triaged before claiming public WHMCS feature parity.

Current verification notes:

- 2026-06-30: `/usr/bin/php8.3 artisan route:list --except-vendor` passed and showed 205 routes, including route surfaces now assigned to AUD-039 and AUD-043.
- 2026-06-30: `/usr/bin/php8.3 artisan schedule:list` passed and confirmed scheduled `domains:process-renewals` and `whmcs:daily`; `domains:process-renewals` remains assigned to AUD-041, while `whmcs:daily` stored-payment auto-capture was fixed under AUD-040.
- 2026-06-30: `/usr/bin/php8.3 artisan migrate:status` passed and showed all migrations as `Ran`.
- 2026-06-30: `/usr/bin/php8.3 artisan test` passed after documentation updates with 115 tests and 497 assertions.
- 2026-06-30 final enterprise audit: `composer audit --no-interaction` reported three medium advisories affecting installed `guzzlehttp/guzzle` 7.11.1 and `guzzlehttp/psr7` 2.11.0; now tracked as AUD-044.
- 2026-06-30 final enterprise audit: `npm audit --omit=dev --json` reported zero production npm vulnerabilities.
- 2026-06-30 final enterprise audit: PHP lint across `app`, `database/migrations`, `routes`, and `tests` passed.
- 2026-06-30 final enterprise audit: `/usr/bin/php8.3 artisan test` passed with 115 tests and 497 assertions.
- 2026-06-30 final enterprise audit: report created at `ENTERPRISE_READINESS_AUDIT.md`; readiness score is 38/100 and production decision is not ready.
- 2026-06-30 AUD-040 repair: stored-payment auto-capture now uses a mockable Stripe stored-payment charge service plus `InvoicePaymentCompletionService`; focused billing catalog suite passed with 5 tests/30 assertions, related payment/provisioning suites passed with 17 tests/103 assertions, and full suite passed with 117 tests/509 assertions.
- 2026-06-30 AUD-045 repair: bulk account-credit invoice payment now uses `InvoicePaymentCompletionService`; focused credit ledger suite passed with 6 tests/40 assertions, related billing/payment lifecycle suite passed with 16 tests/107 assertions, and full suite passed with 119 tests/529 assertions.
- 2026-07-01 AUD-041 repair: scheduled domain auto-renewal now generates renewal invoices and paid renewal invoices trigger registrar renewal; focused domain renewal suite passed with 5 tests/30 assertions, notification/AUD-041 suite passed with 9 tests/40 assertions, related domain/payment/notification suite passed with 29 tests/162 assertions, and full suite passed with 125 tests/561 assertions.
- 2026-07-01 AUD-042 repair: auxiliary registrar writes now fail closed outside local/testing with dummy credentials; focused registrar safety suite passed with 12 tests/64 assertions, related domain suite passed with 28 tests/165 assertions, and full suite passed with 129 tests/587 assertions.
- 2026-07-01 AUD-039 repair: production-visible placeholder routes were unpublished or implemented; focused route-placeholder suite passed with 4 tests/24 assertions, related route/client/admin suite passed with 29 tests/138 assertions, full suite passed with 133 tests/611 assertions, route list showed 188 routes, schedule list and migrate status passed, and code scan found no remaining `501`/`Not implemented` controller route surface.
- 2026-07-02 AUD-043 repair: published public API routes now use dedicated JSON controllers and stable route parameters; focused public API contract suite passed with 5 tests/64 assertions, related API/permission suite passed with 15 tests/135 assertions, full suite passed with 138 tests/675 assertions, route list showed 188 routes, schedule list and migrate status passed, static API route scan found no web client/admin controllers in `routes/api.php`, and code scan found no remaining `501`/`Not implemented` controller route surface.
- 2026-07-02 AUD-046 repair: scheduled commands now use `withoutOverlapping()`/`onOneServer()` guards and chunked `lazyById(100)` scans for large scheduled datasets; focused scheduler safety suite passed with 2 tests/18 assertions, related automation suite passed with 23 tests/126 assertions, full suite passed with 140 tests/693 assertions, route list showed 192 routes, schedule list and migrate status passed, full PHP lint passed, `git diff --check` passed, and static scan found no eager `->get();` calls in the covered scheduled commands.
- 2026-07-02 AUD-044 repair: `guzzlehttp/guzzle` was upgraded from 7.11.1 to 7.13.1 and `guzzlehttp/psr7` from 2.11.0 to 2.12.3; `composer audit --no-interaction` reports no advisories, focused HTTP/provider suite passed with 21 tests/96 assertions, full suite passed with 140 tests/693 assertions, route list showed 188 routes, and composer validate, schedule list, migrate status, full PHP lint, and `git diff --check` passed.
- 2026-07-02 AUD-047 repair: `deploy:check-production` now fails unsafe production defaults and passes explicit safe production overrides; focused deployment configuration suite passed with 2 tests/7 assertions, full suite passed with 142 tests/700 assertions, route list showed 188 routes, schedule list and migrate status passed, full PHP lint passed, and `git diff --check` passed.
- 2026-07-02 OPS-001 drill prep: `deploy:probe-queue` was added and tested; focused queue probe suite passed with 3 tests/10 assertions, local database queue probe passed with `--run-worker-once`, encrypted DB-only backup creation passed, restore into disposable `whmcs_ops001_restore` passed with 56 base tables and 57 migration rows, full suite passed with 145 tests/710 assertions, route list showed 188 routes, schedule list and migrate status passed, full PHP lint passed, and `git diff --check` passed. System `unzip` can list but not extract the AES encrypted backup, so the runbook uses PHP `ZipArchive` for restore extraction.
- 2026-07-02 final WHMCS readiness review: enterprise readiness score is 76/100; final decision is Not ready. New launch blockers are BLOCKER-001 paid suspended-service restoration method mismatch, BLOCKER-002 missing external staging-provider validation, and BLOCKER-003 admin server-level cPHulk success reporting without WHM response confirmation. New feature/commercial gaps are GAP-001 through GAP-020.
- 2026-07-02 BLOCKER-001 repair: paid suspended hosting-service restoration now uses `ProvisioningService::unsuspendAccount()` through `ProvisionHostingAccount`, and failed WHM unsuspension preserves local suspended status. Focused lifecycle suite passed with 2 tests/4 assertions, related provisioning/payment/admin lifecycle suites passed with 20 tests/104 assertions, full suite passed with 147 tests/714 assertions, route list showed 188 routes, and schedule list, event list, migrate status, full PHP lint, and `git diff --check` passed. Interim enterprise readiness score is 78/100; final decision remains Not ready until BLOCKER-002 and BLOCKER-003 are handled.
- 2026-07-02 BLOCKER-003 repair: admin server-level cPHulk flush, add whitelist, add blacklist, and delete actions now verify WHM `metadata.result` before flashing success and surface WHM failure reasons as errors. Focused cPHulk suite passed with 5 tests/25 assertions, related WHM/admin lifecycle suites passed with 19 tests/79 assertions, full suite passed with 152 tests/739 assertions, route list showed 188 routes, and schedule list, event list, migrate status, full PHP lint, and `git diff --check` passed. Interim enterprise readiness score is 82/100; final decision remains Not ready until BLOCKER-002 is handled.
- 2026-07-02 BLOCKER-002 harness: `deploy:validate-staging-providers` added as a non-mutating credential gate. Focused staging-provider validation suite passed with 2 tests/17 assertions; full suite passed with 154 tests/756 assertions. Local command run reports WHM/cPanel, registrar, PayPal, and JazzCash as `PENDING external credentials`, Stripe as ready, and Easypaisa as fail-closed; `--require-credentials` returns exit code 1 until credentials are configured. Route list showed 188 routes, and schedule list, event list, migrate status, full PHP lint, deploy command listing, and `git diff --check` passed. This does not complete external staging validation; the checklist item remains unchecked until real non-production credentials are supplied and drills pass.
- 2026-07-02 GAP triage and GAP-005 repair: GAP-001 through GAP-020 were classified in `ENTERPRISE_READINESS_AUDIT.md` and `ROADMAP.md`. GAP-005 was the only internal-production code gap selected; admin EPP retrieval no longer generates placeholder auth codes and fails closed unless the registrar service returns a confirmed code. Focused EPP regressions passed with 2 tests/8 assertions; related registrar/domain suite passed with 21 tests/118 assertions; full suite passed with 156 tests/764 assertions. Route list showed 188 routes, and schedule list, event list, migrate status, provider credential gate, full PHP lint, and `git diff --check` passed.
- 2026-07-02 Missing Before UI review: BLOCKER-004 was created because `DomainRegistrationService::registerDomain()` sends hardcoded placeholder contact data (`John Doe`, `123 Fake St`, fixed US address/phone) to the registrar and the app does not yet collect enough validated client contact data for a production-safe registrar create payload. Full suite still passed with 156 tests/764 assertions, and route list, schedule list, event list, migrate status, and provider credential gate ran successfully. Enterprise readiness score is 86/100; UI polish should wait until BLOCKER-004 is fixed or live registrar registration is disabled.

## Current Local Test Environment Notes

- 2026-06-28: `/usr/bin/php8.3` has `pdo_mysql` but not `pdo_sqlite`; `phpunit.xml` now defaults to MySQL database `whmcs_test` over the XAMPP socket.
- 2026-06-28: AUD-005 `whmcs:daily` regressions pass with disposable MySQL database `whmcs_test`; `whmcs:daily --dry-run` and `schedule:list` pass under `/usr/bin/php8.3`.
- 2026-06-28: `/opt/lampp/bin/php` has `pdo_sqlite` but is PHP 8.2.12; Composer blocks it because Laravel 13 requires PHP `>= 8.3`.
- 2026-06-28: AUD-017 `tld:sync-pricing` regressions pass with mocked registrar pricing; command also runs against disposable MySQL database `whmcs_test`.
- 2026-06-28: AUD-022 client affiliate top navigation Blade regression passes and confirms the Affiliates link resolves to `client.affiliates.index`.
- 2026-06-28: AUD-023 free service order regression passes and confirms free products redirect to `client.services.index`, create a service, and do not create an invoice.
- 2026-06-28: AUD-028 billing catalog regressions pass with disposable MySQL database `whmcs_test`; coverage includes coupon plus tax invoice totals, taxed daily renewal invoices, and stored-token auto-capture requirements.
- 2026-06-30: AUD-040 billing catalog regressions pass with disposable MySQL database `whmcs_test`; coverage confirms failed stored-payment charges leave invoices unpaid, successful Stripe stored-payment charges record the real PaymentIntent ID, and duplicate transaction IDs are rejected without paying the invoice.
- 2026-06-29: AUD-029 historical currency accessor regression passes with disposable MySQL database `whmcs_test`; coverage confirms stored USD invoice, transaction, and product-pricing currency values are not overridden by a PKR global setting.
- 2026-06-29: AUD-030 fraud failure policy regressions pass with disposable MySQL database `whmcs_test`; coverage confirms missing MaxMind credentials can hold orders for manual review, MaxMind API errors can fail closed, and manual-review service orders do not create services or invoices.
- 2026-06-29: AUD-031 Premium DNS confirmation regressions pass with disposable MySQL database `whmcs_test`; coverage confirms provider failure preserves local state, mocked provider confirmation updates state, and the admin page no longer renders the local-only Premium DNS toggle form.
- 2026-06-29: AUD-037 backup/schedule verification passed with disposable MySQL database `whmcs_test`; `schedule:list` shows `backup:clean` daily at 01:00 and `backup:run` daily at 01:30, and DB-only `backup:run` produced a ZIP containing `db-dumps/mysql-whmcs_test.sql`.
- 2026-06-29: AUD-038 live schema/data verification found drift: configured `whmcs` has 56 tables while current migrations build 45, five DB migration rows have no matching migration file, and two current migration files are pending. No-data schema dumps and diff are in `/tmp/whmcs-aud038-live-schema.sql`, `/tmp/whmcs-aud038-reference-schema.sql`, and `/tmp/whmcs-aud038-schema.diff`.
- 2026-06-29: AUD-038 local schema/migration drift reconciliation passed: restored five missing historical migration files, backed up local `whmcs` to `/tmp/whmcs-aud038-before-reconcile-20260629.sql`, applied the two pending migrations, verified no pending migrations and matching migration history, and confirmed the normalized no-data schema diff between `whmcs` and `whmcs_aud038_reconcile_reference` has 0 lines at `/tmp/whmcs-aud038-reconciled-schema.diff`.
- 2026-06-28: focused feature tests can run under PHP 8.3 with disposable XAMPP MySQL database `whmcs_test`:

```bash
/opt/lampp/bin/mysql --socket=/opt/lampp/var/mysql/mysql.sock -uroot -e "CREATE DATABASE IF NOT EXISTS whmcs_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
/usr/bin/php8.3 artisan test
```
