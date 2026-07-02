# Project Memory

Last updated: 2026-07-02 Missing Before UI review PKT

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
- Modules: `Modules/ExamplePlugin` exists as a starter/example module but is disabled in `modules_statuses.json`; AUD-033 route absence is tested.
- Root repair/test artifacts from AUD-034 were removed from the project root after backup to `/tmp/whmcs-aud034-artifacts-20260628-075934`; absence is covered by `tests/Feature/RootArtifactCleanupTest.php`.

## Current Audit Status

Audit completed on 2026-06-28. Results are permanently tracked in `AUDIT_REPORT.md`.

Verdict: not production ready and not a WHMCS alternative today.

Current phase: **Selected code blockers and GAP-005 are fixed and tested, but BLOCKER-004 must be fixed or live registrar registration disabled before UI polish; production launch also requires external staging-provider validation with real non-production credentials**.

Final decision from 2026-07-02 readiness review:

- Technically enterprise-level: Partially.
- Production-ready: Not yet; BLOCKER-004 plus external staging validation remain.
- WHMCS replacement for this hosting business: Ready after BLOCKER-004 and external staging validation.
- Public WHMCS SaaS/commercial competitor: Not yet.
- Enterprise readiness score: 86/100 after Missing Before UI review.
- Decision: Not ready for UI polish until BLOCKER-004 is fixed or live registrar registration is explicitly disabled.

Launch blockers created:

- BLOCKER-001: Fixed/Tested. `app/Listeners/ProvisionHostingAccount.php` now uses `ProvisioningService::unsuspendAccount()` during queued `InvoicePaid` suspended-service restoration, and regression coverage verifies both successful restore and failed WHM unsuspend preserving local suspended state.
- BLOCKER-002: Local harness implemented; external validation remains pending credentials. `deploy:validate-staging-providers` safely reports credential readiness and fails with `--require-credentials` while required staging/sandbox credentials are missing.
- BLOCKER-003: Fixed/Tested. Admin server-level cPHulk write actions now check WHM API response metadata and return an error with the WHM reason instead of false success when flush/add/delete writes fail.
- BLOCKER-004: Pending. Missing Before UI review found live registrar registration is not production-safe because `DomainRegistrationService::registerDomain()` sends hardcoded placeholder contact fields and the client profile/user schema lacks a complete validated registrant contact payload.

Feature/commercial gaps created:

- GAP-001 through GAP-020 are recorded in `ENTERPRISE_READINESS_AUDIT.md` and summarized in `ROADMAP.md`.
- GAP-005 was classified as must fix now for production and fixed/tested. GAP-001 through GAP-004, GAP-007 through GAP-009, GAP-016, GAP-018, and GAP-019 can defer safely for scoped internal launch. GAP-006 and GAP-017 are not required for the internal WHMCS alternative. GAP-010 through GAP-015 and GAP-020 are required only for a public SaaS/commercial WHMCS competitor.

BLOCKER-001 tested:

- Added `tests/Feature/InvoicePaidHostingLifecycleTest.php`.
- Repaired `ProvisionHostingAccount` to use the existing provisioning adapter instead of directly constructing `WhmProvisioningService` and calling the nonexistent `unsuspend()`.
- Hosting services are restored only when `unsuspendAccount()` succeeds; failed unsuspend attempts leave the local service suspended and do not advance the next due date.
- Verification passed: focused lifecycle test, related provisioning/payment/admin lifecycle tests, full suite with 147 tests / 714 assertions, PHP lint, route list, schedule list, event list, migrate status, and `git diff --check`.

BLOCKER-003 tested:

- Added `tests/Feature/AdminServerCphulkTest.php`.
- Repaired `Admin\ServerController::cphulkAction()` so server-level cPHulk flush, add whitelist, add blacklist, and delete actions require WHM `metadata.result = 1` before flashing success.
- Failed WHM responses now show a session error with the provider reason and do not set a success message.
- Verification passed: focused cPHulk suite, related WHM/admin lifecycle suites, full suite with 152 tests / 739 assertions, PHP lint, route list, schedule list, event list, migrate status, and `git diff --check`.

BLOCKER-002 harness tested:

- Added `deploy:validate-staging-providers` to check WHM/cPanel, Namecheap sandbox registrar, Stripe, PayPal, JazzCash, and Easypaisa fail-closed readiness without provider write mutations.
- Added `tests/Feature/StagingProviderValidationTest.php`.
- Updated `.env.example`, `.env.production.example`, `config/services.php`, and `PRODUCTION_DEPLOYMENT.md` with exact staging credential variables and commands.
- Local run reports `PENDING external credentials` for WHM/cPanel, registrar, PayPal, and JazzCash; Stripe test credentials are present; Easypaisa remains fail-closed.
- `--require-credentials` returns a failing exit code while external credentials are missing.

GAP-005 tested:

- Removed generated placeholder EPP/auth codes from `Admin\DomainController::getEpp()`.
- Added `DomainRegistrationService::getEppCode()` to request registrar information and return a code only when the registrar response includes one.
- Missing/dummy registrar credentials now fail closed with an admin error instead of displaying a fake code.
- Focused EPP regressions and related registrar/domain suites passed.

BLOCKER-004 found:

- `app/Services/DomainRegistrationService.php` sends hardcoded `John Doe`, `123 Fake St`, fixed US address/phone data in Namecheap `domains.create` contact fields.
- User/profile storage currently covers only limited contact data and cannot produce complete registrant/admin/tech/billing details.
- Do not start UI polish while live registrar registration remains enabled with placeholder contact payloads. Fix by adding validated registrant contact data and mapping it into registrar create/transfer/contact payloads, or explicitly disable live registrar registration and keep it manual until implemented.

Open findings: AUD-001 through AUD-047 are tracked. AUD-001 through AUD-047 now have scoped code repairs, verification, local reconciliation, or documented production deployment checks with passing focused tests or environment-backed checks.

## What Has Already Been Fixed

AUD-001 tested:

- Removed mock payment completion from the authenticated client invoice pay route.
- The client pay route now validates the displayed gateway values but does not mark invoices paid, create transactions, set `paid_at`, or provision services without verified gateway completion.
- Added `InvoicePaymentCompletionService` for verified payment completion with transaction idempotency, `paid_at` consistency, and provisioning through `ProvisioningService`.
- Updated the prior provisioning/report regressions to exercise verified completion rather than the unsafe client form post.
- Added client payment-start regressions for unpaid invoice non-mutation, unauthorized invoice access, and already-paid invoice rejection.

AUD-015 tested:

- Updated bulk Stripe success to verify session metadata, owner, payment status, amount, and payment intent before mutating invoices.
- Bulk Stripe now records each paid invoice through `InvoicePaymentCompletionService`, giving each invoice a unique `{payment_intent}-invoice-{id}` transaction ID.
- The shared verified payment completion path now sets `paid_at`, creates the transaction, provisions pending services, and dispatches `InvoicePaid` for each completed bulk invoice.
- Added a bulk Stripe regression covering two invoices/services paid by one Stripe payment intent without transaction ID collision.

AUD-016 tested:

- Standardized account credit on `users.balance`.
- Added a migration that folds existing `users.credit_balance` into `users.balance` and then drops `credit_balance`.
- Updated the client dashboard and funds page to display the owner account balance.
- Updated add-funds Stripe success to use the mockable Stripe checkout wrapper and verify paid status, amount, owner metadata, pending transaction ID, and payment intent before crediting funds.
- Added regressions for final schema, dashboard balance display, add-funds crediting, and bulk pay-by-credit debiting.

AUD-020 tested:

- Updated `InitialDataSeeder` to create the route-required permissions: `view_invoices`, `manage_invoices`, `manage_servers`, `view_tickets`, `reply_tickets`, `manage_products`, `manage settings`, and `view revenue`.
- Seeded `super-admin`, `admin`, `support-staff`, and `client` roles with an explicit permission matrix.
- `super-admin` and `admin` receive the full current route permission set; `support-staff` receives ticket reply/view plus invoice view permissions; `client` receives no admin permissions.
- The seeder clears Spatie permission cache before and after syncing permissions.
- Added a feature test proving the permission rows, role assignments, seeded master admin access, and seeded client denial on a permission-protected admin API route.

AUD-021 tested:

- Implemented `POST /api/login` to validate credentials and issue Sanctum bearer tokens.
- Implemented `POST /api/admin/invoices` to validate invoice input, create invoices plus line items in a database transaction, derive subtotal/tax/total, and return JSON.
- Implemented `POST /api/admin/invoices/{id}/refund` to reject non-paid invoices, record a negative `manual_refund` transaction, and update local invoice status.
- Implemented `POST /api/admin/tickets/{id}/summarize` and `POST /api/admin/tickets/{id}/ai-draft` to return JSON generated through `AiSupportService`.
- Added focused API tests for login success/failure, invoice creation, refund, ticket summary, and draft generation under seeded Sanctum/permission access.

AUD-004 tested:

- Added `App\Services\ProvisioningService` as a compatibility adapter around `WhmProvisioningService`.
- Updated invoice payment, daily automation, and admin cancellation processing to resolve the adapter.
- Updated those call sites to avoid marking service lifecycle state successful when provisioning returns `false`.
- Added a passing unit delegation test and a feature payment/provisioning regression test.
- The default `phpunit.xml` test path now uses disposable MySQL database `whmcs_test` over `/opt/lampp/var/mysql/mysql.sock` because `/usr/bin/php8.3` has `pdo_mysql` but not `pdo_sqlite`.

AUD-006 tested:

- Updated `ProcessBillingAutomation` to resolve `ProvisioningService` instead of `WhmProvisioningService` directly.
- Replaced the nonexistent `suspend()` call with `suspendAccount()`.
- The command now treats a `false` provisioning result as failure and leaves the local service status unchanged.
- Added command feature regressions for successful overdue suspension and failed provisioning.

AUD-005 tested:

- Updated scheduled `whmcs:daily` automation to support a non-mutating `--dry-run` option.
- Removed abandoned invoice `order_id`/`amount` writes and old `order.invoices` duplicate checks.
- Renewal invoices now use the current `invoices` table plus `invoice_items.related_service_id`.
- Added command feature regressions for dry-run safety, current-schema invoice generation, and duplicate unpaid invoice prevention.
- Verified `whmcs:daily --dry-run` and `schedule:list` under PHP 8.3.

AUD-011 tested:

- Added `ClientServicePolicy` and registered it for admin service lifecycle management.
- Added admin POST routes for provision, suspend, unsuspend, and terminate actions.
- Replaced dead module command buttons with CSRF-protected forms.
- Routed actions through `ProvisioningService`, with local status changes only after successful adapter calls.
- Added status guards and activity log entries for success/failure attempts.
- Added feature regressions for form rendering, each successful lifecycle action, provisioning failure, invalid status prevention, and non-admin denial.
- Updated `phpunit.xml`, `.env.example`, `config/database.php`, and queue failed/batch defaults to MySQL defaults.

AUD-012 tested:

- Repaired admin cPanel/Webmail SSO to use `WhmProvisioningService::getSsoUrl($service, $app)`.
- Added policy authorization, active-service/server/account guards, and failure handling for admin SSO.
- Added feature regressions for redirect success, guard failure, adapter failure, and non-admin denial.

AUD-017 tested:

- Updated `tld:sync-pricing` to write `tld_pricings.extension` instead of nonexistent `tld`.
- Normalized registrar TLD keys to lowercase dot-prefixed extensions before persistence.
- Added command feature regressions for normalized insert and existing-row update.

AUD-022 tested:

- Updated the client top navigation affiliate link and active route pattern from singular `client.affiliate.*` to existing plural `client.affiliates.*`.
- Added a Blade render regression proving authenticated client navigation resolves the Affiliates link to `client.affiliates.index`.

AUD-023 tested:

- Updated free service orders to redirect to existing route `client.services.index`.
- Added a feature regression that posts a free service order, asserts the redirect/session status, verifies service creation, and confirms no invoice is generated for a free product.

AUD-024 tested:

- Updated the client ticket close action to load the route-model-bound ticket, enforce owner access, set owned tickets to `closed`, and flash the same `status` key used by other client ticket actions.
- Added feature regressions for closing an owned ticket and rejecting another client's ticket while preserving its `open` status.

AUD-028 tested:

- Added `BillingCalculator` and routed service orders, domain orders, daily renewal invoices, and billing automation renewal invoices through shared tax/coupon total calculation.
- Active `TaxRule` rows now contribute to invoice tax totals; valid `Coupon` rows can reduce service-order invoices, create a negative discount invoice item, and increment usage only after invoice creation.
- Added coupon entry to client service ordering and saved payment method display/ownership validation to client invoice payment.
- Daily auto-capture now requires a tokenized stored Stripe `PaymentMethod` instead of treating `users.stripe_id` alone as enough to charge an invoice.
- Added casts/relationships for coupon, tax, quote, quote item, payment method, and user payment methods. Quote conversion/UI remains a dedicated deferred workflow, but quote models are now structurally usable.
- Added focused regressions for coupon plus tax service order totals, taxed daily renewal invoice totals, and stored-token auto-capture requirements.

AUD-040 tested:

- Added `StripeStoredPaymentService` and `StoredPaymentChargeResult` for daily stored-payment auto-capture.
- Stripe auto-capture now creates and confirms an off-session PaymentIntent against the stored payment method token, then verifies successful status, amount, currency, and transaction ID.
- `whmcs:daily` no longer calls `Invoice::markPaid()` or creates synthetic Stripe transactions directly for stored-payment captures.
- Successful stored-payment captures are completed through `InvoicePaymentCompletionService::recordVerifiedPayment()`, preserving transaction idempotency, `paid_at`, provisioning, and `InvoicePaid` listener behavior.
- Failed charges, missing/invalid charge results, and duplicate transaction IDs leave invoices unpaid and do not create invoice transactions.
- Focused tests cover failed stored-payment charge, successful verified PaymentIntent recording, and duplicate transaction ID rejection.

AUD-029 tested:

- Updated invoice, transaction, and product-pricing currency accessors to preserve stored historical currency values when present.
- Global/default currency is now only a fallback for blank legacy rows.
- Added a focused regression proving USD invoice, transaction, and pricing records remain USD while the current global setting is PKR.

AUD-030 tested:

- Added configurable fraud failure policy values: `fail_open`, `fail_closed`, and `manual_review`.
- Missing MaxMind credentials and MaxMind API exceptions now return explicit policy outcomes instead of silently failing open.
- Client service ordering declines fail-closed fraud results and holds manual-review results before creating a service or invoice.
- Admin settings expose the MaxMind failure policy, and the order form now displays fraud hold/decline flash messages.
- Added focused regressions for missing credentials/manual review, API error/fail closed, and service-order hold behavior.

AUD-031 tested:

- Premium DNS admin requests now require `DomainRegistrationService::setPremiumDns()` confirmation before local state changes.
- The default domain service refuses Premium DNS changes because no supported registrar/provider Premium DNS purchase or activation API is wired yet.
- The admin domain page displays Premium DNS state without rendering the previous local-only toggle form.
- Added focused regressions for provider failure preserving local state, mocked provider confirmation updating state, and the admin page omitting the Premium DNS toggle form.

AUD-037 verified:

- Scheduler registration is present for backup cleanup and backup execution: `backup:clean` daily at 01:00 and `backup:run` daily at 01:30.
- Disposable XAMPP MySQL database `whmcs_test` was migrated to current schema before backup verification.
- DB-only backup completed successfully against `whmcs_test` with notifications disabled and an isolated destination path.
- ZIP manifest inspection confirmed the archive contained `db-dumps/mysql-whmcs_test.sql`; generated verification artifact was removed afterward.
- Production backup destination, retention, encryption password, notification recipient, and restore drill remain deployment-specific checks.

AUD-038 drift reconciled locally:

- Restored five missing historical migration files: `2026_06_22_170600_create_orders_table`, `2026_06_22_171500_create_configurable_options_and_addons_tables`, `2026_06_22_193706_add_votes_to_knowledgebase_articles_table`, `2026_06_22_201020_create_network_issues_table`, and `2026_06_23_002300_create_client_groups_table`.
- Backed up the configured local `whmcs` DB to `/tmp/whmcs-aud038-before-reconcile-20260629.sql` before applying pending migrations. A routine-inclusive dump failed because the local MariaDB system table `mysql.proc` needs `mysql_upgrade`, so the backup includes table data and triggers without stored routines.
- Applied pending migrations `2026_06_28_000001_add_invoice_number_to_invoices_table` and `2026_06_28_000002_merge_credit_balance_into_user_balance`; local `users.credit_balance` summed to `0.00` before the drop.
- Configured local `whmcs` and disposable migration-built `whmcs_aud038_reconcile_reference` both have 56 base tables.
- `artisan migrate:status` shows no pending migrations, and migration file names match DB migration history.
- Reconciled no-data schema artifacts are `/tmp/whmcs-aud038-reconciled-live-schema.sql`, `/tmp/whmcs-aud038-reconciled-reference-schema.sql`, and `/tmp/whmcs-aud038-reconciled-schema.diff`; normalized schema diff has 0 lines and column/index/foreign-key diffs are clean.
- Focused migration tests and the full MySQL-backed test suite passed after reconciliation.
- Production still requires a fresh production backup and staging dry run before applying these migrations outside local.

AUD-034 tested:

- Backed up root-level development artifacts to `/tmp/whmcs-aud034-artifacts-20260628-075934`.
- Removed `find_orphans.php`, `fix_methods.php`, `test_blade.php`, and `test_view*.html` from the project root.
- Added a regression test that asserts those artifacts are absent from `base_path()`.

Tracking system created:

- `AUDIT_REPORT.md`
- `PROJECT_MEMORY.md`
- `FIX_LOG.md`
- `TESTING_CHECKLIST.md`
- `ROADMAP.md`
- `.gitignore` safety update

Final coverage verification added on 2026-06-30:

- AUD-039: reachable web/admin/client/API routes no longer return `501` or `Not implemented`; unsupported placeholders were unpublished or implemented.
- AUD-040: `whmcs:daily` stored-payment auto-capture checked for a Stripe token but still marked invoices paid and created a successful transaction without a verified gateway charge. Fixed and tested on 2026-06-30.
- AUD-041: scheduled `domains:process-renewals` renewal-before-payment risk is fixed and tested; it now creates renewal invoices and renews domains only after paid renewal invoices.
- AUD-042: auxiliary domain writes for nameservers, DNS records, registrar lock, WHOIS privacy, contacts, email forwarding, and private nameservers now fail closed outside local/testing with dummy registrar credentials.
- AUD-043: public API routes now use dedicated JSON controllers and stable route parameters for published client/admin API surfaces.
- AUD-046: scheduled automation now uses `withoutOverlapping()` and `onOneServer()` scheduler guards plus `lazyById(100)` chunked scans in the covered scheduled command datasets.
- AUD-044: Composer Guzzle advisories are fixed; `guzzlehttp/guzzle` is upgraded to 7.13.1 and `guzzlehttp/psr7` to 2.12.3.
- AUD-047: production deployment configuration is now enforced by `deploy:check-production`, production environment examples, configurable secure headers, and `PRODUCTION_DEPLOYMENT.md`.

Verification commands run during final coverage audit:

- `git status --short` was clean before documentation updates.
- `/usr/bin/php8.3 artisan route:list --except-vendor` passed and showed 205 registered routes, including the newly documented placeholder route surface.
- `/usr/bin/php8.3 artisan schedule:list` passed and confirmed `domains:process-renewals`, `whmcs:daily`, backups, TLD sync, domain sync, uptime, and currency schedules.
- `/usr/bin/php8.3 artisan migrate:status` passed and showed all migrations as `Ran`.

Final enterprise readiness audit completed on 2026-06-30:

- Report created at `ENTERPRISE_READINESS_AUDIT.md`.
- Enterprise readiness score: 38/100.
- Production readiness decision: not production ready and not ready to market as a commercial WHMCS alternative.
- No regression was found in already-tested AUD-001 through AUD-038 during this pass.
- AUD-043, AUD-044, and AUD-047 were fixed and tested after the final coverage audit.
- AUD-044: `composer audit` previously reported medium advisories in installed `guzzlehttp/guzzle` 7.11.1 and `guzzlehttp/psr7` 2.11.0; fixed on 2026-07-02 by upgrading to patched versions.
- AUD-045: bulk account-credit invoice payment bypass through `InvoicePaymentCompletionService` and the `InvoicePaid` listener lifecycle is fixed and tested.
- AUD-047: production deployment checks now fail unsafe production defaults such as debug mode, local URLs, unencrypted/insecure sessions, debug logs, missing backup encryption, synchronous queues, and unreviewed or `unsafe-eval` CSP.
- OPS-001: `deploy:probe-queue` dispatches a harmless queued job and verifies that a worker consumes it; production should pass without `--run-worker-once`, while local/staging smoke tests can use `--run-worker-once`. The local database queue probe passed with `--run-worker-once`, and a DB-only encrypted backup was restored into disposable `whmcs_ops001_restore` with 56 base tables and 57 migration rows before cleanup. Remaining launch validation requires staging WHM/cPanel, registrar, and payment-provider credentials.

Verification commands run during final enterprise readiness audit:

- `git status --short` was clean before documentation updates.
- `/usr/bin/php8.3 artisan route:list --except-vendor` passed and showed 205 registered routes.
- `/usr/bin/php8.3 artisan schedule:list` passed and showed the scheduled automation surface.
- `/usr/bin/php8.3 artisan migrate:status` passed and showed all migrations as `Ran`.
- PHP lint across `app`, `database/migrations`, `routes`, and `tests` passed.
- `composer audit --no-interaction` failed with three medium advisories, now tracked as AUD-044.
- `npm audit --omit=dev --json` reported zero production npm vulnerabilities.
- `/usr/bin/php8.3 artisan test` passed with 115 tests and 497 assertions.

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

- `app/Http/Controllers/Client/InvoiceController.php`: AUD-001 removed mock payment completion from the client pay route; real gateway start/callback routing is covered by AUD-002/AUD-003.
- `app/Http/Controllers/Client/PaymentController.php`: AUD-002/AUD-003 tested gateway routing and callback verification; Easypaisa still fails closed until its signed contract is implemented.
- `app/Http/Controllers/Client/BulkInvoiceController.php`: AUD-015 bulk Stripe completion and AUD-016 balance-ledger debit coverage are tested.
- `app/Console/Commands/DailyAutomation.php`: AUD-005 schema/runtime safety is tested; broader automation policy and any remaining abandoned order-model cleanup remain for later billing/architecture audit work.
- `app/Console/Commands/ProcessBillingAutomation.php`: AUD-006 fixed; deeper invoice generation/late-fee policy still needs broader automation review.
- `app/Services/WhmProvisioningService.php`: WHM TLS verification disabled; mock behavior for `mockhost`.
- `database/seeders/InitialDataSeeder.php`: AUD-020 seeds the current route permission matrix; future protected routes should add permissions and role assignments here with a focused seeder/access test.
- `app/Http/Controllers/AuthController.php` still handles API login; AUD-043 moved the other published client/admin API surfaces to dedicated `App\Http\Controllers\Api` controllers with JSON contracts.
- `app/Services/DomainRegistrationService.php`: dummy registrar fallback simulates success; AUD-018 fixed client-facing TLD pricing to return active rows keyed by lowercase extension with `register`, `renew`, and `transfer` values.
- `app/Http/Controllers/Admin/ClientServiceController.php`: AUD-011 lifecycle actions and AUD-012 admin SSO are tested; broader WHM TLS/staging safety remains AUD-009.
- `app/Http/Controllers/Client/ServiceController.php`: AUD-023 free service redirect and AUD-030 fraud manual-review hold behavior are tested; broader service order/payment/provisioning behavior remains covered by separate billing and WHM audit items.
- `app/Services/FraudProtectionService.php`: AUD-030 is tested; unavailable MaxMind checks use the configured fail-open/fail-closed/manual-review policy, and manual review is represented through the service result for order consumers.
- `app/Http/Controllers/Client/TicketController.php`: AUD-024 close action is tested; broader ticket lifecycle remains covered by separate support/email audit items.
- `app/Console/Commands/PipeEmailCommand.php`: AUD-025 is tested; new inbound emails create a ticket plus first `TicketReply`, existing owned ticket replies append and reopen, and stdin remains the production default with `--file=` available for fixture/manual replay.
- `app/Http/Controllers/Admin/DomainController.php`: renewal failures and AUD-031 Premium DNS provider-confirmation behavior are tested; Premium DNS no longer updates local state without service confirmation.
- `app/Http/Controllers/Client/FundController.php` and dashboard code: AUD-016 standardized account credit on `users.balance`; production migration still needs a DB backup because it drops `users.credit_balance`.
- `app/Console/Commands/SyncTldPricing.php`: AUD-017 fixed and AUD-018 client domain orders now consume synced pricing through the keyed pricing lookup.
- `app/Console/Commands/DailyAutomation.php`: AUD-040 is tested; stored-payment auto-capture now requires verified Stripe PaymentIntent success and shared payment completion before marking invoices paid.
- `app/Console/Commands/ProcessDomainRenewals.php`: AUD-041 is fixed and tested; scheduled domain renewal is now invoice/payment driven.
- `app/Services/DomainRegistrationService.php`: AUD-042 is fixed and tested for auxiliary DNS/contact/privacy/nameserver dummy-success writes; AUD-008 covered register/transfer/renew fail-closed behavior.
- `routes/api.php`: AUD-043 is fixed; published API routes now point to dedicated JSON controllers with stable `{invoice}`, `{service}`, and `{ticket}` route parameters.
- `composer.lock`: AUD-044 is fixed; Guzzle security advisories are resolved by `guzzlehttp/guzzle` 7.13.1 and `guzzlehttp/psr7` 2.12.3.
- `app/Console/Commands/ValidateProductionConfiguration.php`: AUD-047 is fixed; `deploy:check-production` enforces production-safe environment, session, logging, queue, backup, and CSP settings before deployment.
- `Modules/ExamplePlugin`: starter module kept in the tree but disabled; route absence is covered by `tests/Feature/ExamplePluginDisabledTest.php`.
- Root repair/test artifacts from AUD-034 are removed from the project root; backup lives outside the project root at `/tmp/whmcs-aud034-artifacts-20260628-075934`.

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

Database-dependent feature tests can run with XAMPP MySQL using a disposable database:

```bash
/opt/lampp/bin/mysql --socket=/opt/lampp/var/mysql/mysql.sock -uroot -e "CREATE DATABASE IF NOT EXISTS whmcs_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
/usr/bin/php8.3 artisan test
```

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

Fix BLOCKER-004 before UI polish, then rerun this Missing Before UI review.

Reason: AUD-001 through AUD-047, BLOCKER-001, BLOCKER-003, and GAP-005 are fixed/tested, and BLOCKER-002 has a local harness. The remaining internal pre-UI issue is registrar contact payload safety; after that, UI polish can proceed while production launch remains gated by staging provider integrations, supervised queue workers, scheduled backups, and restore drills.
