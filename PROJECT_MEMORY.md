# Project Memory

Last updated: 2026-07-06 AUD-036 env-secret evidence hardening PKT

## What This App Is

This is a Laravel 13 / PHP 8.3 billing and hosting management application intended to provide WHMCS-like functionality: client area, admin area, products/services, invoices, recurring billing, payments, WHM/cPanel provisioning, domain management, support tickets, notifications, roles/permissions, cron automation, reports, backups, and fraud checks.

Workspace path: `/opt/lampp/htdocs/whmcs`  
User-provided run command: `cd /opt/lampp/htdocs/whmcs && /usr/bin/php8.3 artisan serve --port=8083`

## Current Architecture

- Backend: Laravel 13.
- Frontend: Blade templates with compiled data-hook JavaScript and Tailwind assets. No active React/Vue app found; Alpine has been removed from the production bundle after UI-POLISH-031.
- Auth: Laravel Breeze-style auth plus Spatie Permissions and Sanctum.
- Database: `.env` points to MySQL database `whmcs` on `127.0.0.1:3306`.
- Queue/cache/session: database drivers configured in `.env`.
- Payments: Stripe/PayPal packages installed; JazzCash code exists and is locally tested; Easypaisa is not exposed as a supported gateway.
- WHM/cPanel: `App\Services\WhmProvisioningService`.
- Domains: `App\Services\DomainRegistrationService` for Namecheap automation plus a registry-backed `manual` registrar adapter that fails closed for non-automated external registrar management.
- Audit logs: OwenIt auditing package is present for selected models; AUD-032/AUD-049 added immutable balanced accounting ledger entries for invoice money movement.
- Backups: Spatie backup configured and scheduled.
- Modules: `Modules/ExamplePlugin` exists as a production-safe contract example but is disabled in `modules_statuses.json`; AUD-031 validates the manifest/route contract, and AUD-046 adds signed marketplace package install/enable/disable review flow.
- Root repair/test artifacts from AUD-034 were removed from the project root after backup to `/tmp/whmcs-aud034-artifacts-20260628-075934`; absence is covered by `tests/Feature/RootArtifactCleanupTest.php`.

## Current Audit Status

Audit completed on 2026-06-28. Results are permanently tracked in `AUDIT_REPORT.md`.

Verdict: not production ready and not a WHMCS alternative today.

Current phase: **Selected code blockers, GAP-005, BLOCKER-004, the Missing Before UI registrar read-path hardening, UI polish through UI-POLISH-032, AUD-020 module action reliability, AUD-021/AUD-045 service upgrade/downgrade, AUD-022/AUD-050 support SLA/escalation and commercial queue workflow, AUD-023 admin reporting, AUD-024 client portal workflow/accessibility coverage, AUD-025 staff permission matrix, AUD-026 local security review, AUD-028 bank transfer reconciliation, AUD-029/AUD-052 versioned public API and commercial webhook contract, AUD-030 outbound webhook subscriptions, AUD-031 module contract, AUD-032/AUD-049 accounting ledger, AUD-033/AUD-053 commercial UI polish and tenant boundary coverage, AUD-034 accessibility evidence, AUD-035 CI/staging test matrix, AUD-037/AUD-038 CI gates, AUD-041 gateway settlement reconciliation, AUD-044 commercial order acceptance, AUD-046 module marketplace, AUD-051 commercial reporting, AUD-048 gateway webhook/IPN ingress, AUD-047 multiple-registrar adapter coverage, AUD-043 encrypted backup/restore drill evidence, AUD-003 local default CLI PHP alignment, and AUD-036 local launch-readiness gate are fixed/tested locally; production launch still requires external staging-provider validation with real non-production credentials**.

WHMCS audit AUD-036 tested:

- Added `deploy:launch-readiness` to aggregate local launch gates for PHP 8.3 runtime, production config, async queue, backup encryption, production build/no-sourcemap artifacts, CI/matrix/checklist evidence, and required deploy command registration.
- Added `deploy:validate-staging-evidence` and `docs/STAGING_EVIDENCE_LOG.md` so `--require-staging` cannot pass on credentials alone; every production runtime, provider read/write, payment, queue/scheduler/mail, backup/offsite/retention, and rollback evidence row must be concrete and redacted.
- Hardened `deploy:validate-staging-evidence` with row-specific evidence labels so vague non-placeholder prose cannot satisfy the staging gate; provider read evidence now records `deploy:validate-staging-providers --require-credentials --run-read-checks` directly before the aggregate `deploy:launch-readiness --require-staging` gate is run, requires WHM, Namecheap, Stripe, PayPal, and JazzCash trace labels, and rejects invalid calendar dates in `Owner/date`.
- Hardened the evidence parser to reject duplicate evidence-key rows instead of allowing a later row to silently overwrite an earlier row.
- Hardened the evidence parser to reject common unredacted secret-like evidence values, including raw gateway secret keys, env/credential assignments, private key blocks, and Luhn-valid card numbers.
- Added `docs/PRODUCTION_LAUNCH_CHECKLIST.md` to separate local launch gates from external staging gates.
- Added `LaunchReadinessCommandTest` and `StagingEvidenceValidationTest` coverage for safe local pass with staging warning, unsafe production config failure, production sourcemap rejection, required-staging failure when external credentials are absent, and evidence-log failure while rows are pending.
- Latest continuation verification passed: touched PHP/test lint, focused staging evidence/launch/matrix suite with 18 tests / 89 assertions after env-style secret assignment rejection, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, staging matrix verifier with 17 audited rows, full PHP suite with 305 tests / 2968 assertions, and `git diff --check`.
- Previous continuation verification passed: touched PHP/test lint, focused staging evidence/launch/matrix suite with 17 tests / 87 assertions after secret-like evidence rejection, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, staging matrix verifier with 17 audited rows, full PHP suite with 304 tests / 2966 assertions, and `git diff --check`.
- Latest continuation verification passed: touched PHP/test lint, focused staging evidence/launch/matrix suite with 16 tests / 85 assertions after duplicate evidence-row rejection, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, staging matrix verifier with 17 audited rows, full PHP suite with 303 tests / 2964 assertions, and `git diff --check`.
- Continuation verification passed: touched PHP/test lint, focused staging evidence/launch/matrix suite with 15 tests / 83 assertions after the provider-read label and valid ISO calendar date hardening, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, staging matrix verifier with 17 audited rows, full PHP suite with 302 tests / 2962 assertions, and `git diff --check`.
- Earlier continuation verification passed: touched PHP/test lint, focused staging evidence/launch/matrix suite with 13 tests / 79 assertions, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, staging matrix verifier with 17 audited rows, full PHP suite with 300 tests / 2958 assertions, and `git diff --check`.
- Verification passed: touched PHP/test lint, focused deployment/evidence/matrix suite with 24 tests / 137 assertions, deploy command registration including `deploy:validate-staging-evidence`, actual `/usr/bin/php8.3 artisan deploy:launch-readiness`, expected failing `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` while repository rows are pending, staging matrix verifier with 17 audited rows, full PHP suite with 298 tests / 2954 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 39, Open 0, Needs staging validation 14, Remaining total 14.
- Remaining risk: production launch still requires completed `docs/STAGING_EVIDENCE_LOG.md` rows, `deploy:validate-staging-evidence`, `deploy:launch-readiness --require-staging`, provider write drills, queue/scheduler/mail, staging backup/restore, offsite retention, rollback, and production runtime evidence.

WHMCS audit AUD-003 tested:

- Added user-level symlink `/home/amir45/.local/bin/php -> /usr/bin/php8.3`, which is earlier than `/opt/lampp/bin` in this user's `PATH`.
- Plain `php` now reports PHP 8.3.31, Composer reports PHP 8.3.31, and `php artisan route:list --except-vendor` works without an explicit `/usr/bin/php8.3`.
- Verification passed: pre-fix plain Artisan failed with PHP 8.2.12 platform error; post-fix `which php`, `php -v`, `composer --version`, route list with 291 routes, focused backup-restore command suite with 3 tests / 16 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 39, Open 1, Needs staging validation 13, Remaining total 14.
- Remaining risk: production web/FPM runtime confirmation remains launch evidence under `AUD-036`; XAMPP's root-owned `/opt/lampp/bin/php` symlink still points at 8.2.12 and should not be used for this Laravel 13 app.

WHMCS audit AUD-043 tested:

- Added `deploy:verify-backup-restore` to create encrypted DB-only backups, extract with `ZipArchive` using `BACKUP_ARCHIVE_PASSWORD`, restore through the MySQL client into disposable `aud043_*`/`whmcs_restore_*` databases, verify table/migration counts, and drop the restore database by default.
- Added `BackupRestoreDrillCommandTest` for encryption preflight, unsafe restore database rejection, and command-flow guardrails.
- Verification passed: touched PHP/test lint, deploy command registration, focused backup-restore drill suite with 3 tests / 16 assertions, local encrypted restore drill with archive `storage/app/private/aud043-backup-restore-drills/aud043-local-drill.zip`, SHA256 `e9d31d924fc92df1ae4dfddbfb7acf84f0ec3ecd80553044c627796d4063d6cc`, 63 restored tables, 70 restored migrations, verified restore database cleanup, adjacent deployment/matrix suite with 10 tests / 74 assertions, matrix verifier, production config gate, provider validation with only expected external credential blockers, route list with 291 routes, no production sourcemaps, full PHP suite with 290 tests / 2920 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 38, Open 2, Needs staging validation 13, Remaining total 15.
- Remaining risk: offsite backup destination, retention operations, and production rollback rehearsal remain launch-runbook work under `AUD-036`; external provider/staging evidence remains separate.

WHMCS audit AUD-053 tested:

- Added `CommercialTenantBoundaryTest` for configured company branding and client tenant isolation.
- Guest and authenticated portal shells now use the configured `company_name` as the document title and visible brand, emit `data-brand-shell`, and apply the configured brand color through CSS variables to the default mark.
- Client domain portal routes now resolve index, show, DNS read, DNS update, registration, and transfer ownership through `getOwnerId()`, so permitted sub-accounts can operate the owner account while other-client domains remain forbidden/hidden.
- Verification passed: touched PHP/test lint, adjacent tenant/UI/client/domain/API suite with 35 tests / 987 assertions, `npm run build`, route list with 291 routes, provider validation with only expected external credential blockers, full PHP suite with 287 tests / 2904 assertions, no production sourcemaps, and `git diff --check`.
- Backlog after this local fix: Complete 37, Open 3, Needs staging validation 13, Remaining total 16.
- Remaining risk: deployed browser/manual commercial QA and external provider/staging evidence remain launch work.

WHMCS audit AUD-044 tested:

- Added explicit commercial order acceptance coverage to `OrderLifecycleTest`.
- The regression verifies client order lists/details are owner-scoped, staff can search/filter orders by status and domain, fraud-review order detail exposes approve/cancel operations and review reason, and approval reuses the reviewed order into invoice/service-linked pending-payment state.
- Added admin order operations reporting to `AdminReportService`, with report-page table and CSV export for status counts, invoice-linked orders, service-linked orders, and order totals.
- `AdminReportMetricsTest` now covers the report panel and `orders` CSV export.
- Verification passed: touched PHP/test lint, focused order/report suite with 8 tests / 92 assertions, adjacent order/report/UI/client/API suite with 20 tests / 937 assertions, admin order/report route lists, Vite build, no production sourcemaps, full PHP suite with 285 tests / 2879 assertions, full route list with 291 routes, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this local fix: Complete 36, Open 4, Needs staging validation 13, Remaining total 17.
- Remaining risk: real WHM/cPanel provisioning, payment provider, queue/scheduler, backup/restore, and production launch evidence remain under staging-validation items.

WHMCS audit AUD-052 tested:

- Added explicit commercial API/webhook surface regression coverage to `PublicApiContractTest`.
- The regression verifies versioned `/api/v1` client/admin invoices, services, domains, orders, tickets, products, servers, and webhook subscription routes are published, Sanctum protected, and zero-trust protected.
- It also verifies legacy `/api` compatibility for key integration routes, constrains `POST /payment/webhooks/{gateway}` to Stripe/PayPal/JazzCash, and checks OpenAPI coverage for the commercial API and outbound webhook contract.
- Existing AUD-029/AUD-030/AUD-048 implementation already provides the expanded versioned API, signed outbound webhook subscriptions/retry flow, and signed provider webhook/IPN ingress.
- Verification passed: syntax check, focused public API contract suite with 9 tests / 309 assertions, adjacent API/webhook/payment/security/staging/marketplace suite with 36 tests / 499 assertions, API route list with 91 routes, payment route list exposing the constrained provider webhook route, Vite build, no production sourcemaps, full PHP suite with 284 tests / 2854 assertions, full route list with 291 routes, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this local fix: Complete 35, Open 5, Needs staging validation 13, Remaining total 18.
- Remaining risk: real Stripe/PayPal/JazzCash webhook delivery and settlement evidence remains under payment-provider staging validation items; production/staging launch evidence remains under staging-validation items.

WHMCS audit AUD-050 tested:

- Added explicit commercial support queue regression coverage to `SupportTicketWorkflowTest`.
- The regression verifies breached-SLA filtering by assigned staff, queue visibility for SLA/assignment controls, ticket detail workflow forms, and escalation controls/routes.
- Existing AUD-022 implementation already provides controlled departments/priorities, priority-based SLA targets, staff assignment, breached queue filtering, first-response tracking, and escalation reason tracking.
- Verification passed: support test lint, focused support workflow suite with 5 tests / 45 assertions, adjacent support/UI/accessibility/client/API suite with 19 tests / 948 assertions, admin ticket route list, Vite build, no production sourcemaps, provider validation with only expected external credential blockers, full PHP suite with 283 tests / 2732 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 34, Open 6, Needs staging validation 13, Remaining total 19.
- Remaining risk: real mail-provider delivery and email piping remain under `AUD-027`; broader production/staging evidence remains under staging-validation items.

WHMCS audit AUD-047 tested:

- Added `App\Services\Registrars\ManualRegistrarProvider` as a second concrete provider adapter behind the registrar registry.
- Registered `manual` in `config/registrars.php` with no automated write operations and documented it in `REGISTRAR_PROVIDERS.md`.
- The manual adapter implements `RegistrarProvider` and intentionally returns `false` for availability, registration, transfer, renewal, and sync calls so it cannot mark domains registrar-confirmed without external evidence.
- Verification passed: touched PHP/test lint, focused registrar/staging suite with 27 tests / 157 assertions, provider validation with only expected external credential blockers, full PHP suite with 282 tests / 2718 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 33, Open 7, Needs staging validation 13, Remaining total 20.
- Remaining risk: Namecheap sandbox write/read drills and any fully automated additional registrar remain staging/provider work.

WHMCS audit AUD-048 tested:

- Added dedicated `POST /payment/webhooks/{gateway}` provider ingress for Stripe, PayPal, and JazzCash.
- Stripe webhooks validate the configured `STRIPE_WEBHOOK_SECRET`; PayPal capture webhooks use the SDK's webhook verifier when `PAYPAL_WEBHOOK_ID` is configured and a deterministic `PAYPAL_WEBHOOK_SIGNING_SECRET` fallback for local harness tests; JazzCash IPN reuses the provider secure hash.
- Valid provider events settle invoices through `InvoicePaymentCompletionService`; duplicate provider events are idempotent, transaction-ID conflicts return `409`, and invalid signatures do not mutate invoices or transactions.
- Updated CSRF exemptions to cover only the existing provider callback route and the new provider webhook route; updated env examples for webhook secrets.
- Verification passed: touched PHP/test lint, focused payment/security suite with 15 tests / 97 assertions, adjacent billing/API/webhook/report/staging suite with 47 tests / 499 assertions, payment route checks exposing `POST payment/webhooks/{gateway}`, `npm run build`, no emitted production sourcemaps, provider validation with only expected external credential blockers, full route list with 291 routes, full PHP suite with 281 tests / 2704 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 32, Open 8, Needs staging validation 13, Remaining total 21.
- Remaining risk: real Stripe, PayPal, and JazzCash sandbox webhook delivery evidence remains under payment-provider staging validation items.

WHMCS audit AUD-051 tested:

- Added commercial report pack coverage for product revenue mix, client cohort revenue/MRR, and billed-client tax jurisdiction detail.
- `AdminReportService` now exposes product revenue, cohort, and jurisdiction summaries plus CSV exports for `product_revenue`, `client_cohorts`, and `tax_jurisdictions`.
- Admin reports now render Product Revenue, Client Cohorts, and Tax Jurisdictions panels with export links.
- `AdminReportMetricsTest` covers the new panels, derived values, staff exclusion from cohorts, and CSV output.
- Verification passed: touched PHP/test lint, focused report suite with 3 tests / 36 assertions, adjacent reporting/accounting/payment suite with 34 tests / 305 assertions, report route list, `npm run build`, no emitted production sourcemaps, provider validation with only expected external credential blockers, full route list with 290 routes, full PHP suite with 277 tests / 2675 assertions, and `git diff --check`.
- Backlog after this local fix: Complete 31, Open 9, Needs staging validation 13, Remaining total 22.
- Remaining risk: tax jurisdiction reporting uses current billed-client country/state because invoices do not snapshot historical tax address fields; external provider settlement files and staging drills remain tracked under staging-validation items.

WHMCS audit AUD-041 tested:

- Added `gateway_settlement_records` with imported provider settlement rows, matched local transaction links, status classification, signed provider/local amounts, variance, raw payload, and importer metadata.
- Added `GatewaySettlementImportService` to upsert settlement rows by gateway/provider event ID and classify `matched`, `missing_local`, `pending_local`, `currency_mismatch`, and `amount_mismatch` rows from deterministic local transaction matching.
- Added admin report CSV import, provider settlement reconciliation summary, and `provider_settlement` export.
- Added `GatewaySettlementReconciliationTest` covering matched, missing-local, amount-mismatch, invalid CSV header rejection, and report/export visibility.
- Verification passed: focused settlement import suite with 2 tests / 24 assertions, adjacent reporting/accounting/payment suite with 33 tests / 287 assertions, migration, report route list, `npm run build`, full PHP suite with 276 tests / 2657 assertions, route list with 290 routes, no emitted production sourcemaps, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this local fix: Complete 30, Open 11, Needs staging validation 12, Remaining total 23.
- Remaining risk: real provider settlement files for Stripe, PayPal, and JazzCash still need staging/operator evidence under launch gates; broader product/client cohort and tax compliance reports were completed locally under `AUD-051`.

WHMCS audit AUD-035 tested:

- Added `docs/STAGING_TEST_MATRIX.md` with CI gates, provider readiness rows, launch gates, and required staging evidence fields.
- Added `scripts/aud035-staging-matrix.mjs` and `npm run audit:staging-matrix` to verify the matrix.
- Wired the matrix verifier into GitHub Actions before the frontend build.
- Added `StagingTestMatrixTest` to guard matrix coverage and CI wiring.
- Verification passed: focused matrix suite with 3 tests / 41 assertions, adjacent CI/provider suite with 8 tests / 76 assertions, `npm run build`, full PHP suite with 274 tests / 2633 assertions, route list with 289 routes, no emitted production sourcemaps, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 29, Open 12, Needs staging validation 12, Remaining total 24.
- Remaining risk: the matrix records staging drills, but WHM/cPanel, registrar, PayPal, JazzCash, queue/scheduler, mail, backup/restore, and settlement evidence still require real non-production credentials.

WHMCS audit AUD-034 tested:

- Added `AccessibilityComplianceTest` for core admin/client workflow pages with seeded fixtures.
- The regression asserts document titles, main/nav landmarks, non-empty headings, accessible names for links/buttons, labels for form controls, no positive tab-order traps, no inline handlers/JavaScript URLs, and CSS/JS support for focus-visible, high-contrast, Escape, and modal first-focus behavior.
- The test exports 14 authenticated admin/client HTML artifacts to `storage/framework/testing/accessibility`.
- Added `scripts/aud034-axe.mjs` and `npm run audit:a11y` to run `axe-core` against the exported artifacts with WCAG 2/2.1 A/AA tags.
- Patched shared layout mobile drawer and notification controls with accessible names/control wiring, added global focus-visible and high-contrast CSS guardrails, and bound labels on admin invoice actions, ticket queue/detail workflows, and settings controls.
- Verification passed: focused accessibility suite with 3 tests / 180 assertions, axe artifact scan over 14 pages, adjacent workflow suite with 10 tests / 747 assertions, `npm run build`, production `npm audit --omit=dev`, full PHP suite with 271 tests / 2592 assertions, route list with 289 routes, no emitted production sourcemaps, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 28, Open 13, Needs staging validation 12, Remaining total 25.
- Remaining risk: this is automated/local evidence; a human assistive-technology and keyboard pass against deployed staging remains prudent before public launch.

WHMCS audit AUD-033 tested:

- Added `CommercialUiPolishTest` with seeded admin/client fixtures spanning core admin dashboard, clients, orders, domains, invoices, services, tickets, products, reports, servers, settings, module marketplace, and client dashboard/services/orders/invoices/tickets/domains/affiliates/knowledgebase/API tokens/sub-accounts.
- The regression asserts mobile sidebar shell hooks, scroll-safe layout hooks, responsive wrappers, real route links, no placeholder anchors, no inline handlers, no JavaScript URLs, no stale "Not implemented" or "Coming soon" copy, and page-specific commercial workflow controls.
- Polished admin order detail route links and approve/cancel confirmations, admin/client invoice item table wrappers, admin ticket reply labeling/escalation confirmation, module marketplace action confirmations, settings marketplace signing-key copy, and mobile-safe API-token/sub-account controls.
- Verification passed: touched-file lint, focused commercial UI polish suite with 2 tests / 443 assertions, adjacent workflow/placeholder/marketplace suite with 36 tests / 890 assertions, `npm run build`, full PHP suite with 268 tests / 2412 assertions, route list with 289 routes, no emitted production sourcemaps, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 27, Open 14, Needs staging validation 12, Remaining total 26.
- Remaining risk: AUD-033 is complete locally through deterministic render coverage rather than a saved screenshot pack; broader WCAG/manual keyboard evidence was completed locally under `AUD-034`, and external provider/staging validation remains separate.

WHMCS audit AUD-037/AUD-038 tested:

- Added GitHub Actions CI with separate PHP 8.3 test-suite and frontend build artifact jobs.
- PHP CI job validates Composer metadata, installs dependencies, starts a MySQL 8.4 service with `whmcs_test`, runs migrations, and executes PHPUnit through `phpunit.ci.xml`.
- Added `phpunit.ci.xml` so hosted CI uses TCP MySQL at `127.0.0.1` instead of the local XAMPP socket in `phpunit.xml`.
- Frontend CI job runs `npm ci`, `npm run build`, rejects emitted `.map` files, and uploads `public/build` as the `vite-build` artifact.
- Added `CiGateConfigurationTest` so the PHP version, MySQL service, CI PHPUnit config, build command, sourcemap policy, and artifact upload cannot drift silently.
- Verification passed: CI-gate regression with 2 tests / 16 assertions through both Artisan and `/usr/bin/php8.3 ./vendor/bin/phpunit -c phpunit.ci.xml`, PHP lint for the new test, `composer validate --strict --no-check-publish`, `npm run build` with no production sourcemaps, full PHP suite with 266 tests / 1969 assertions, route list with 289 routes, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 26, Open 15, Needs staging validation 12, Remaining total 27.
- Remaining risk: first remote GitHub Actions execution still needs to run after push/PR; external provider/staging validation remains separate.

WHMCS audit AUD-046 tested:

- Added signed local module marketplace packaging around the AUD-031 module contract.
- Added `ModuleMarketplaceService` to inspect `.zip` packages under `storage/app/module-marketplace` or `MODULE_MARKETPLACE_PACKAGES_PATH`, verify `.sha256` plus HMAC `.sig` sidecars, reject path traversal/multiple-root archives, and require `marketplace-reviewed` contract status.
- Marketplace installs write modules to `Modules/{Name}` and keep them disabled in `modules_statuses.json` until explicit enablement; enable revalidates the module contract and disable flips the status off.
- Added admin web and legacy/versioned admin API routes for marketplace inventory, install, enable, and disable, gated by `manage settings`.
- Added docs/env coverage for `MODULE_MARKETPLACE_SIGNING_KEY` and package path configuration.
- Verification passed: focused marketplace/module suite with 7 tests / 60 assertions, adjacent API/permission/route suite with 48 tests / 622 assertions, full PHP suite with 264 tests / 1953 assertions, route list with 289 routes, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 24, Open 17, Needs staging validation 12, Remaining total 29.
- Remaining risk: real third-party commercial distribution still needs signing-key custody, vendor review policy, and operational release procedures before accepting outside vendors.

WHMCS audit AUD-032/AUD-049 tested:

- Added `accounting_ledger_entries` with immutable model guards; ledger rows throw on update/delete.
- Added `AccountingLedgerService` to post balanced debit/credit entries for settled invoice transactions and invoice statement adjustments.
- Verified payments, account-credit payments, bank-transfer reconciliation, refunds, credit notes, voids, and invoice adjustments now post through the ledger from the existing payment/accounting services.
- Pending bank-transfer receipts do not post ledger entries until admin reconciliation.
- Admin reports now include ledger reconciliation and CSV exports for raw ledger rows plus transaction-vs-ledger variance by gateway/currency.
- Added `AccountingLedgerTest` for balanced postings, bank-pending behavior, immutability, and export reconciliation.
- Verification passed: focused ledger/accounting/report suite with 19 tests / 189 assertions, adjacent payment/API/report suite with 45 tests / 482 assertions, migration applied, admin report route check passed, full PHP suite with 261 tests / 1919 assertions, route list with 277 routes, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this local fix: Complete 23, Open 18, Needs staging validation 12, Remaining total 30.
- Remaining risk: external gateway settlement imports/provider reconciliation evidence remain open under `AUD-041`; direct admin status-only paid changes can still create operational variance, now visible in ledger reconciliation.

WHMCS audit AUD-031 tested:

- Added `ModuleContractService` to load and validate module manifests under `Modules/*/module.json`.
- Documented the supported module lifecycle, extension points, route rules, and security rules in `docs/MODULE_CONTRACT.md`.
- Updated `ExamplePlugin` with a non-empty manifest, semver, lifecycle declarations, extension points, permission gates, route prefixes, and security constraints.
- Replaced generated resourceful placeholder routes/controllers with read-only admin web/API example endpoints gated by `manage settings`; the module remains disabled in `modules_statuses.json`.
- Added `ModuleContractTest` coverage for manifest validation, route safety, and documentation coverage; expanded `ExamplePluginDisabledTest` to prove the new route names/URLs are still absent while disabled.
- Verification passed: focused module suite with 4 tests / 34 assertions, adjacent route/API/permission suite with 45 tests / 588 assertions, full route list with 277 routes and no enabled module routes, full PHP suite with 257 tests / 1877 assertions, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 21, Open 20, Needs staging validation 12, Remaining total 32.

WHMCS audit AUD-030 tested:

- Added durable outbound webhook subscriptions with encrypted signing secrets and hidden secret serialization.
- Added webhook delivery records with payload, attempt count, response status/body, retry timestamps, delivered timestamps, and failure state.
- Added signed HTTPS POST delivery through `DispatchWebhookDelivery` using `X-Webhook-Event`, `X-Webhook-Delivery`, `X-Webhook-Timestamp`, and `X-Webhook-Signature` HMAC headers.
- Added admin API endpoints on legacy `/api` and versioned `/api/v1` surfaces for list/create/show/update/disable/test/retry, gated by `manage settings`.
- Published lifecycle webhook events for `invoice.paid`, `order.approved`, `order.cancelled`, `ticket.created`, and `ticket.replied`.
- Added OpenAPI coverage for webhook subscription, test, and retry endpoints.
- Verification passed: focused webhook suite with 6 tests / 48 assertions, adjacent API/order/payment/ticket/permission suite with 32 tests / 416 assertions, migrations, API route list with legacy and versioned webhook endpoints, full route list with 277 routes, full PHP suite with 254 tests / 1847 assertions, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 20, Open 21, Needs staging validation 12, Remaining total 33.

WHMCS audit AUD-029 tested:

- Added a versioned `/api/v1` Sanctum JSON API while retaining legacy `/api` compatibility.
- Added client domain and order JSON endpoints with owner scoping and hidden `transfer_auth_code`.
- Added admin domain, service, and order JSON endpoints with existing permission gates.
- Added admin order approve/cancel API actions that use the existing `OrderService` lifecycle.
- Hid `Server::api_token` at the model serialization layer so related server payloads cannot leak credentials through new or future JSON endpoints.
- Added `docs/openapi.yaml` covering the published v1 contract.
- Expanded `PublicApiContractTest` for versioned endpoints, owner scoping, admin permissions, order lifecycle mutations, hidden domain transfer/server secrets, and OpenAPI path coverage.
- Verification passed: focused public API contract suite with 8 tests / 165 assertions, adjacent API/security/permission/placeholder suite with 50 tests / 606 assertions, full suite with 248 tests / 1785 assertions, API route list with legacy and versioned endpoints, full route list with 263 routes, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 19, Open 22, Needs staging validation 12, Remaining total 34.

WHMCS audit AUD-028 tested:

- Bank-transfer receipts now create `pending` transactions with `pending_reconciliation` provider status instead of marking invoices paid immediately.
- Pending bank receipts do not reduce `paidAmount()` or `balanceDue()` until an admin reconciles them.
- Admin invoice detail now shows bank transfer instructions, transaction status, and a reconciliation action for pending bank-transfer receipts.
- Reconciliation updates the transaction to `completed`/`reconciled`, stores admin/timestamp/notes metadata, writes `activity_logs` and `audits` rows, and runs the existing paid-invoice lifecycle when the invoice is fully settled.
- Cash and manual Stripe payments still use the verified manual-payment path.
- Verification passed: focused manual/bank payment suite with 6 tests / 63 assertions, adjacent invoice/accounting/payment/report suite with 37 tests / 288 assertions, full suite with 245 tests / 1684 assertions, admin invoice route list including the reconciliation route, full route list with 219 routes, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 18, Open 23, Needs staging validation 12, Remaining total 35.

WHMCS audit AUD-026 tested:

- Hid `two_factor_secret` and `two_factor_recovery_codes` from serialized `User` responses, including `/api/user`.
- Added `Referrer-Policy` and `Permissions-Policy` defaults to the existing secure-header middleware/config and covered the full hardened header set.
- Updated the 2FA middleware to preserve the requested URL through the challenge flow so confirmed 2FA users return to the intended page after successful verification.
- Added `SecurityReviewTest` coverage for hardened headers/CSP, limited CSRF exemption configuration, 2FA challenge return behavior, API user secret redaction, and Sanctum/admin permission enforcement.
- Verification passed: focused security suite with 5 tests / 37 assertions, adjacent auth/RBAC/API/config/profile suite with 24 tests / 215 assertions, full suite with 243 tests / 1653 assertions, route list with 218 routes, `npm run build`, provider validation with only expected external credential blockers, `composer audit --no-interaction`, `npm audit --omit=dev`, dangerous-call source scan across app/routes/config/resources, and `git diff --check`.
- Backlog after this fix: Complete 17, Open 24, Needs staging validation 12, Remaining total 36.

WHMCS audit AUD-025 tested:

- Added a `super-admin` Gate bypass so the owner role can pass policy/permission checks without every focused test manually seeding permissions.
- Expanded `InitialDataSeeder` permissions for client, invoice, order, domain, service, ticket, product, report/audit, server, settings, and revenue access.
- Split admin web routes into permission-gated read/manage groups for clients, invoices, orders, domains, services, tickets, products, reports, audit logs, servers, and settings.
- Support staff now keep read/support access for invoices, domains, services, and tickets but are forbidden from billing mutations, domain renewals, service lifecycle actions, reports, audit logs, and settings.
- Verification passed: focused RBAC suite with 3 tests / 47 assertions, adjacent API/route/admin workflow suite with 63 tests / 574 assertions, full suite with 238 tests / 1616 assertions, route list with 218 routes, `npm run build`, provider validation with only expected external credential blockers, and `git diff --check`.
- Backlog after this fix: Complete 16, Open 25, Needs staging validation 12, Remaining total 37.

WHMCS audit AUD-024 tested:

- Added `ClientPortalWorkflowTest` with seeded client portal fixtures for dashboard, services, service ordering, service detail, invoices, tickets, domains, orders, affiliates, and knowledgebase.
- Core client portal render coverage now asserts reachable routes, no placeholder `href="#"` links, no inline event handlers, explicit control labels/accessibility names, and mobile-safe invoice table wrapping.
- Client service detail now labels package-change, uptime, cancellation, and whitelist-IP controls; icon-only service credential/monitor buttons have accessible names.
- Client invoice, service, ticket, knowledgebase, and affiliate pages now use explicit labels instead of placeholder-only names for primary controls.
- Hardened `WhmProvisioningService::isIpBlacklisted()` against provider records that expose only uppercase `IP` or lowercase `ip`, fixing a client service page 500 found by the portal fixture.
- Verification passed: focused portal suite with 1 test / 93 assertions, adjacent client workflow/route suite with 49 tests / 552 assertions, full suite with 237 tests / 1587 assertions, `npm run build`, route list with 218 routes, provider validation with only expected external credential blockers, Chromium mobile smoke on 11 authenticated client pages, and `git diff --check`.
- Backlog after this fix: Complete 15, Open 26, Needs staging validation 12, Remaining total 38.

WHMCS audit AUD-023 tested:

- Added `AdminReportService` for deterministic report calculations.
- Admin reports now show current MRR, billable/suspended services, monthly service churn, lost MRR, A/R aging buckets, current-month tax totals, gateway settlement, and provider refund rows.
- A/R aging uses invoice `balanceDue()` so partial settled transactions reduce open balances.
- Added `admin.reports.export` for MRR, aging, tax, and settlement CSV exports.
- Verification passed: focused admin report suite with 2 tests / 18 assertions, adjacent report/accounting/invoice export suite with 18 tests / 121 assertions, and admin report route checks.
- Backlog after this fix: Complete 14, Open 27, Needs staging validation 12, Remaining total 39.

WHMCS audit AUD-022 tested:

- Added controlled support department and priority choices.
- Added ticket SLA fields for first-response due, resolution due, first response, resolution, SLA status, escalation time, and escalation reason.
- Admin ticket queue now filters by department, assignee, and SLA state and shows assigned staff/SLA status.
- Admin ticket detail now supports assignment, department/priority workflow updates, and escalation with a required reason.
- Staff replies mark first response and update SLA status; client ticket pages show pending first-response timing.
- Fixed client ticket search grouping so an ID search remains scoped to the authenticated owner.
- Verification passed: focused support/notification/AI/client-close suite with 11 tests / 48 assertions, migration and ticket route checks, adjacent API/placeholder suite with 39 tests / 423 assertions, full suite with 234 tests / 1476 assertions, `npm run build`, `deploy:validate-staging-providers`, full route list, and `git diff --check`.
- Backlog after this fix: Complete 13, Open 28, Needs staging validation 12, Remaining total 40.

Final decision from 2026-07-02 readiness review:

- Technically enterprise-level: Partially.
- Production-ready: Not yet; external staging validation remains.
- WHMCS replacement for this hosting business: Ready after external staging validation.
- Public WHMCS SaaS/commercial competitor: Not yet.
- Enterprise readiness score: 100/100 local readiness after client service/domain polish, admin service/invoice shortcut cleanup, admin domain mobile-header polish, admin domain interaction cleanup, client service interaction cleanup, admin service terminate-confirmation cleanup, admin invoice bulk-action cleanup, client invoice bulk-selection cleanup, admin invoice manual-payment cleanup, shared currency-selector interaction cleanup, legacy navigation logout cleanup, admin ticket bulk-action cleanup, admin product delete-confirmation cleanup, admin product pricing-form cleanup, shared profile modal/status cleanup, Alpine dependency removal, client sub-account removal-confirmation cleanup, client API token revocation-confirmation cleanup, admin client bulk-action cleanup, admin TLD pricing delete-confirmation cleanup, admin server index confirmation cleanup, miscellaneous admin destructive-action confirmation cleanup, admin domain filter submit cleanup, cPHulk management confirmation cleanup, client affiliate referral-copy cleanup, admin dashboard chart/link cleanup, admin invoice/settings compiled-hook cleanup, client invoice print cleanup, payment redirect auto-submit cleanup, CSP script policy hardening, shared layout mobile-drawer cleanup, client sub-account invite-modal cleanup, and legacy navigation menu/dropdown cleanup.
- Decision: UI polish can start locally; production launch still waits on external staging-provider validation.

Launch blockers created:

- BLOCKER-001: Fixed/Tested. `app/Listeners/ProvisionHostingAccount.php` now uses `ProvisioningService::unsuspendAccount()` during queued `InvoicePaid` suspended-service restoration, and regression coverage verifies both successful restore and failed WHM unsuspend preserving local suspended state.
- BLOCKER-002: Local harness implemented; external validation remains pending credentials. `deploy:validate-staging-providers` safely reports credential readiness and fails with `--require-credentials` while required staging/sandbox credentials are missing.
- BLOCKER-003: Fixed/Tested. Admin server-level cPHulk write actions now check WHM API response metadata and return an error with the WHM reason instead of false success when flush/add/delete writes fail.
- BLOCKER-004: Fixed/Tested locally. `DomainRegistrationService::registerDomain()` now builds registrant/admin/tech/billing contacts from validated user profile fields and fails closed before calling Namecheap when required contact data is missing or invalid.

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

- Added `deploy:validate-staging-providers` to check WHM/cPanel, Namecheap sandbox registrar, Stripe, PayPal, and JazzCash readiness without provider write mutations.
- Added `tests/Feature/StagingProviderValidationTest.php`.
- Updated `.env.example`, `.env.production.example`, `config/services.php`, and `PRODUCTION_DEPLOYMENT.md` with exact staging credential variables and commands.
- Local run reports `PENDING external credentials` for WHM/cPanel, registrar, PayPal, and JazzCash; Stripe test credentials are present; Easypaisa is not exposed as a supported provider.
- `--require-credentials` returns a failing exit code while external credentials are missing.

GAP-005 tested:

- Removed generated placeholder EPP/auth codes from `Admin\DomainController::getEpp()`.
- Added `DomainRegistrationService::getEppCode()` to request registrar information and return a code only when the registrar response includes one.
- Missing/dummy registrar credentials now fail closed with an admin error instead of displaying a fake code.
- Focused EPP regressions and related registrar/domain suites passed.

BLOCKER-004 fixed/tested:

- Added registrar contact fields to user profiles: `address1`, `address2`, `city`, `state`, and `postal_code`; existing `phone`, `company`, and `country` are now fillable and editable through the profile form.
- `DomainRegistrationService::registerDomain()` maps the validated profile into Namecheap registrant, admin, tech, and billing contact fields and no longer hardcodes `John Doe`, `123 Fake St`, or fixed US phone/address data.
- Live registrar registration fails closed without calling Namecheap when the profile is incomplete or invalid.
- Verification passed: focused registrar safety suite with 16 tests / 78 assertions, profile suite with 6 tests / 32 assertions, full suite with 159 tests / 781 assertions, route list, schedule list, event list, migrate status, provider credential gate, full PHP lint, and `git diff --check`.

Missing Before UI rerun hardening:

- Reran the Missing Before UI review after BLOCKER-004 and found one closed-in-turn safety gap: dummy registrar read methods could still return fake nameservers, DNS records, WHOIS contacts, email forwarding, availability, and registrar pricing outside local/testing when credentials were missing.
- `DomainRegistrationService` now confines dummy registrar read data to local/testing. In production-like environments with missing/dummy credentials, reads return `false` or empty arrays and `syncDomainInfo()` leaves local domain state unchanged.
- Added registrar safety coverage proving production dummy reads do not return placeholder data or mutate domain status, expiry, lock, or privacy fields.
- Verification passed: focused registrar safety suite with 17 tests / 88 assertions, profile suite with 6 tests / 32 assertions, full suite with 160 tests / 791 assertions, route list, schedule list, event list, migrate status, provider credential gate, full PHP lint, and `git diff --check`.

UI-POLISH-001 tested:

- Started UI polish on the client dashboard.
- Dashboard primary actions now point to real routes (`client.services.index` and `client.funds.index`) instead of `href="#"`.
- Dashboard cards use tighter spacing, smaller radii, and simpler fixed count rendering.
- Added `x-cloak` for the mobile drawer and switched the frontend bundle to `@alpinejs/csp` so Alpine works under the current CSP without adding `unsafe-eval`.
- Browser verification passed at 1440px and 390px with no console warnings/errors, no main-content `href="#"` links, mobile drawer closed on load, and screenshots saved to `/tmp/whmcs-dashboard-desktop.png` and `/tmp/whmcs-dashboard-mobile.png`.
- Verification passed: focused dashboard/navigation suite with 6 tests / 30 assertions, full suite with 161 tests / 795 assertions, `npm run build`, route list, schedule list, event list, migrate status, provider credential gate, production npm audit, full PHP lint, Playwright-core browser check, and `git diff --check`.

UI-POLISH-002 tested:

- Continued UI polish on admin service and invoice management screens.
- Admin service detail shortcut cards now point to implemented admin SSO, linked domain detail, and client cPHulk routes instead of `href="#"`.
- Admin service shortcut cards are limited to active hosting services and use the tighter card sizing from the client service polish.
- Admin invoice index print action now links to the existing invoice PDF route instead of a placeholder anchor plus inline `window.open`.
- Added route/UI regressions for admin service shortcut routes and admin invoice index actions.
- Browser verification passed at 1440px and 390px for admin service and invoice pages with no console/page errors, no `href="#"` links, no horizontal overflow, and screenshots saved to `/tmp/whmcs-admin-service-desktop.png`, `/tmp/whmcs-admin-service-mobile.png`, `/tmp/whmcs-admin-invoices-desktop.png`, and `/tmp/whmcs-admin-invoices-mobile.png`.
- Verification passed: focused route-placeholder suite with 9 tests / 50 assertions, full suite with 165 tests / 817 assertions, `npm run build`, placeholder scan, CDP Chromium browser check, and `git diff --check`.

UI-POLISH-003 tested:

- Fixed the admin domain detail header for mobile.
- Replaced the nested `div`/`h2` header slot markup with inline flex content that fits the shared layout `h1`.
- Long domain names now truncate inside the page header, the back link remains a real route, and the status pill is hidden on narrow screens instead of pushing content off-screen.
- Added a long-domain render regression for the admin domain detail header.
- Mobile Chromium verification for `/admin/domains/{domain}` passed with no console/page errors, no `href="#"`, no document-level horizontal overflow, and screenshot saved to `/tmp/whmcs-admin-domain-detail-mobile.png`.
- Verification passed: focused route-placeholder suite with 10 tests / 55 assertions, full suite with 166 tests / 822 assertions after resetting the shared MySQL test schema, Blade/PHP lint for touched files, Vite build, production npm audit, and CDP Chromium mobile check.

UI-POLISH-004 tested:

- Cleaned up admin domain detail interactions after the mobile-header pass.
- Moved admin domain detail tab switching, DNS row insertion, email-forward row insertion, private nameserver form toggling, auto-submit switches, and nameserver-delete confirmation out of inline Blade handlers and into the compiled `resources/js/app.js` bundle.
- Removed the unreachable transfer modal from the domain detail page; the dedicated transfer page remains the supported transfer workflow.
- Fixed the admin domain transfer route order by registering `admin.domains.transfer.create` and `admin.domains.transfer.process` before the resource route so `/admin/domains/transfer` is not captured as `{domain}`.
- Added regressions proving the admin domain detail page uses data-driven handlers without `onclick=`, `onchange=`, or `onsubmit=`, and proving the transfer create route renders the transfer page.
- CDP Chromium verification against the running local server passed for `/admin/domains/{domain}` with no console/page errors, no inline event handlers, no `href="#"`, no horizontal overflow, and working tab/add-row/toggle controls.
- Verification passed: focused route-placeholder suite with 11 tests / 65 assertions, full suite with 167 tests / 832 assertions, route list showed 188 routes, touched PHP/Blade lint passed, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and `git diff --check` passed.

UI-POLISH-005 tested:

- Cleaned up client service detail interactions after the admin domain interaction pass.
- Monitor deletion confirmation, cancellation panel open/close, and cancellation request confirmation now use the compiled JS `data-confirm` and `data-toggle-target` hooks instead of inline Blade handlers.
- Added route/UI regression coverage proving the client service detail page renders real shortcut routes, monitor deletion route, cancellation data hooks, and no `onclick=`, `onsubmit=`, or `href="#"`.
- CDP Chromium mobile verification against the running local server passed for `/client/services/{service}` with no console/page errors, no inline event handlers, no `href="#"`, no horizontal overflow, and working cancellation toggle plus monitor/cancellation confirm hooks.
- Verification passed: focused route-placeholder suite with 11 tests / 71 assertions, full suite with 167 tests / 838 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and browser smoke passed.

UI-POLISH-006 tested:

- Cleaned up the admin service detail terminate action after the client service interaction pass.
- The destructive terminate-account confirmation now uses the compiled JS `data-confirm` hook instead of an inline `onsubmit` handler, while keeping the same route and disabled-state behavior.
- Added route/UI regression coverage proving the admin service detail page renders the terminate confirmation data hook and no `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 11 tests / 74 assertions, full suite with 167 tests / 841 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and `git diff --check` passed.

UI-POLISH-007 tested:

- Cleaned up admin invoice index bulk interactions after the admin service terminate-confirmation pass.
- Bulk action confirmation now uses the compiled JS `data-confirm` hook instead of an inline button `onclick`.
- Select-all checkbox behavior now uses the compiled JS `data-check-all-target` hook instead of an inline Blade `<script>`.
- Added route/UI regression coverage proving the admin invoice index renders the bulk confirmation and select-all data hooks, has no stale inline select-all script, and has no `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 11 tests / 79 assertions, full suite with 167 tests / 846 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and `git diff --check` passed.

UI-POLISH-008 tested:

- Cleaned up client invoice index bulk-selection interactions after the admin invoice bulk-action pass.
- Select-all and selected-count/bulk-bar behavior now use compiled JS `data-check-all-target`, `data-bulk-selection`, and `data-selection-checkbox` hooks instead of an inline Blade `<script>`.
- Added route/UI regression coverage proving the client invoice index renders the bulk-confirm route, invoice show/print routes, bulk-selection data hooks, no stale inline select-all script, and no `onclick=`, `onsubmit=`, or `href="#"`.
- CDP Chromium mobile verification against `http://127.0.0.1:8083/client/invoices` passed at 390px with no console/page errors, no horizontal overflow, the selected count changing from 0 to 1, and the bulk bar appearing after select-all.
- Verification passed: focused route-placeholder suite with 12 tests / 94 assertions, full suite with 168 tests / 861 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, browser smoke passed, and `git diff --check` passed.

UI-POLISH-009 tested:

- Cleaned up the shared authenticated app layout after the client invoice bulk-selection pass.
- The currency selector now uses the compiled JS `data-submit-on-change` hook instead of an inline `onchange` handler.
- Added route/UI regression coverage that renders multiple currencies, proves the shared selector posts to `currency.switch`, and rejects the old inline `onchange=`.
- Verification passed: focused route-placeholder suite with 13 tests / 99 assertions, full suite with 169 tests / 866 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and `git diff --check` passed.

UI-POLISH-010 tested:

- Cleaned up the legacy top navigation partial after the shared app-layout currency pass.
- The desktop and mobile logout controls now use semantic POST submit buttons instead of anchor tags with inline `onclick` form submission.
- Added route/UI regression coverage proving the legacy navigation renders the logout POST action, includes submit buttons, and rejects the old inline `onclick`, `event.preventDefault()`, and `this.closest('form').submit()` pattern.
- Verification passed: focused route-placeholder suite with 14 tests / 104 assertions, full suite with 170 tests / 871 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, and `git diff --check` passed.

UI-POLISH-011 tested:

- Cleaned up admin ticket index bulk interactions after the legacy navigation logout pass.
- Bulk action confirmation now uses the compiled JS `data-confirm` hook instead of an inline button `onclick`.
- Select-all checkbox behavior now uses the compiled JS `data-check-all-target` hook instead of an inline Blade `<script>`.
- Added route/UI regression coverage proving the admin ticket index renders the bulk route, export/show routes, bulk confirmation hook, select-all data hook, and no stale inline select-all script, `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 15 tests / 114 assertions, full suite with 171 tests / 881 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, admin ticket view scan passed, and `git diff --check` passed.

UI-POLISH-012 tested:

- Cleaned up admin product catalog deletion after the admin ticket bulk-action pass.
- Product deletion confirmation now uses the compiled JS `data-confirm` hook instead of an inline button `onclick`.
- Added route/UI regression coverage proving the admin product index renders create/edit/delete routes, the product delete confirmation hook, and no stale `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 16 tests / 122 assertions, full suite with 172 tests / 889 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, admin product view scan passed, and `git diff --check` passed.

UI-POLISH-013 tested:

- Cleaned up client sub-account team-member removal after the admin product delete-confirmation pass.
- Team-member removal confirmation now uses the compiled JS `data-confirm` hook instead of an inline form `onsubmit` handler.
- Added route/UI regression coverage proving the client sub-account index renders the removal route, the team-member removal confirmation hook, and no stale `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 17 tests / 128 assertions, full suite with 173 tests / 895 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, client sub-account view scan passed, and `git diff --check` passed.

UI-POLISH-014 tested:

- Cleaned up client API token revocation after the client sub-account removal-confirmation pass.
- Fixed the client API token route names so the page resolves `client.api-tokens.*` instead of unpublished doubled `client.client.api-tokens.*` route names.
- API token revocation confirmation now uses the compiled JS `data-confirm` hook instead of an inline form `onsubmit` handler.
- Added route/UI regression coverage proving the client API token index renders create/revoke routes, the token revocation confirmation hook, and no stale `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: API token routes now publish as `client.api-tokens.*`; focused route-placeholder suite with 18 tests / 135 assertions, full suite with 174 tests / 902 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, client API token/sub-account view scan passed, and `git diff --check` passed.

UI-POLISH-015 tested:

- Cleaned up admin client bulk actions after the client API token revocation-confirmation pass.
- Bulk client deletion confirmation now uses the compiled JS `data-confirm` hook instead of an inline button `onclick`.
- Select-all checkbox behavior now uses the compiled JS `data-check-all-target` hook instead of an inline Blade `<script>`.
- Added route/UI regression coverage proving the admin client index renders bulk/export/show routes, the bulk confirmation hook, select-all data hook, and no stale inline select-all script, `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 19 tests / 145 assertions, full suite with 175 tests / 912 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, admin client view scan passed, and `git diff --check` passed.

UI-POLISH-016 tested:

- Cleaned up admin TLD pricing deletion after the admin client bulk-action pass.
- TLD removal confirmation now uses the compiled JS `data-confirm` hook instead of an inline button `onclick`.
- Added route/UI regression coverage proving the admin TLD pricing index renders store/update/delete routes, the TLD removal confirmation hook, and no stale `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 20 tests / 153 assertions, full suite with 176 tests / 920 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, touched admin client/TLD view scan passed, and `git diff --check` passed.

UI-POLISH-020 tested:

- Cleaned up client service cPHulk, admin client cPHulk, and admin server cPHulk confirmations after the admin domain filter pass.
- IP removal and server cPHulk flush confirmations now use the compiled JS `data-confirm` hook instead of inline form `onsubmit` handlers.
- Added route/UI regression coverage proving the cPHulk management pages render their action routes and confirmation hooks without stale `onclick=`, `onsubmit=`, or `href="#"`.
- Verification passed: focused route-placeholder suite with 24 tests / 223 assertions, full suite with 180 tests / 990 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, touched cPHulk view scan passed, and `git diff --check` passed.

UI-POLISH-021 tested:

- Cleaned up the client affiliate referral-link copy interaction after the cPHulk management pass.
- The referral copy button now uses the compiled JS `data-copy-target` and `data-copy-success-target` hooks instead of an inline `onclick` handler and page-local Blade script.
- Added route/UI regression coverage proving the affiliate page renders the referral link and compiled copy hooks without stale `copyReferralLink()`, `onclick=`, or `href="#"`.
- Verification passed: focused affiliate regression with 1 test / 8 assertions, focused route-placeholder suite with 25 tests / 231 assertions, full suite with 181 tests / 998 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, touched affiliate/app JS scan passed, and `git diff --check` passed.

UI-POLISH-022 tested:

- Cleaned up the admin dashboard chart and recent ticket interaction after the client affiliate referral-copy pass.
- Admin dashboard revenue chart rendering now uses bundled Chart.js from `resources/js/app.js` with `data-dashboard-revenue-chart` / `data-chart` markup instead of a Blade-local CDN script.
- Recent dashboard tickets now expose real `admin.tickets.show` anchors instead of a row-level inline `onclick="window.location=..."` handler.
- Added route/UI regression coverage proving the dashboard renders the compiled chart hook and ticket links without the old CDN script, inline chart creation, row `window.location`, `onclick=`, or `href="#"`.
- Verification passed: focused dashboard regression with 1 test / 9 assertions, focused route-placeholder suite with 26 tests / 240 assertions, full suite with 182 tests / 1007 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, touched dashboard/app JS scan passed, and `git diff --check` passed.

UI-POLISH-023 tested:

- Cleaned up admin invoice show print controls and admin settings color mirroring after the dashboard chart/link pass.
- Admin invoice show now uses compiled `data-print-page` and `data-print-on-load` hooks instead of inline `onclick="window.print()"` and a page-local print script.
- Admin settings brand color inputs now use the compiled `data-sync-value-target` hook instead of inline `onchange`/`onkeyup` mirroring.
- Added route/UI regression coverage proving invoice show and settings render the compiled hooks without stale inline print, load, color-mirroring, or click handlers.
- Verification passed: focused invoice/settings regression with 1 test / 17 assertions, focused route-placeholder suite with 27 tests / 257 assertions, full suite with 183 tests / 1024 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, touched invoice/settings Blade scan passed, and `git diff --check` passed.

UI-POLISH-024 tested:

- Cleaned up the standalone client invoice print template after the admin invoice/settings compiled-hook pass.
- Client invoice print now loads the compiled app bundle and uses the shared `data-print-on-load` hook instead of `body onload="window.print()"`.
- Added route/UI regression coverage proving the client print view renders the print-on-load hook and compiled asset without stale `onload=`, inline `window.print()`, raw `<script>`, or `javascript:` output.
- Verification passed: focused client print regression with 1 test / 7 assertions, focused route-placeholder suite with 28 tests / 264 assertions, full suite with 184 tests / 1031 assertions, `npm run build` passed, and touched client print Blade scan passed.

UI-POLISH-025 tested:

- Cleaned up the standalone client payment redirect template after the client invoice print pass.
- Payment redirect now loads the compiled app bundle and uses the shared `data-submit-on-load` hook instead of `body onload="document.getElementById('payment_form').submit();"`.
- Added route/UI regression coverage proving the redirect view renders the submit-on-load hook and compiled asset without stale `onload=`, `document.getElementById`, raw `<script>`, or `javascript:` output.
- Verification passed: focused payment redirect regression with 1 test / 7 assertions, focused route-placeholder suite with 29 tests / 271 assertions, full suite with 185 tests / 1038 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, full app/view inline-handler scan passed, and `git diff --check` passed.

UI-POLISH-026 tested:

- Hardened the default and example CSP after the compiled-script cleanup.
- Default `script-src` now allows only `'self'`; the stale `unsafe-inline` script allowance and jsDelivr Chart.js host were removed from `config/security.php`, `.env.example`, and `.env.production.example`.
- `deploy:check-production` now fails reviewed production configs that still allow `script-src 'unsafe-inline'` or the old jsDelivr script host.
- Added CSP regressions in `tests/Feature/ProductionConfigurationCheckTest.php`.
- Verification passed: focused production-config suite with 4 tests / 12 assertions, full suite with 187 tests / 1043 assertions, `npm run build` passed, `npm audit --omit=dev` reported zero vulnerabilities, `git diff --check` passed, and Chromium dashboard smoke confirmed the emitted CSP header, chart initialization, mobile drawer behavior, no horizontal overflow, and no console/CSP errors.

UI-POLISH-027 tested:

- Cleaned up the shared authenticated-layout mobile drawer after the CSP script policy hardening pass.
- The app layout now uses compiled `data-mobile-sidebar` hooks instead of Alpine `mobileMenuOpen` state and `@click` expressions for drawer open, overlay close, and close-button behavior.
- The compiled drawer controller updates ARIA state, animates the overlay/panel classes, locks body scroll while open, closes on Escape, and clears the drawer state when resizing back to desktop width.
- Added shared-layout route/UI regression coverage proving the dashboard shell renders the compiled drawer hooks and no longer renders `mobileMenuOpen`, `@click=`, or inline currency `onchange=` output.
- Verification passed: focused shared-layout regression with 1 test / 11 assertions, focused route-placeholder suite with 29 tests / 277 assertions, `npm run build` passed, full suite passed with 187 tests/1049 assertions, production npm audit passed, touched layout/app JS scan passed, `git diff --check` passed, and Chromium mobile drawer smoke confirmed closed/open/closed states, body scroll locking, no horizontal overflow, and no console/CSP errors. The temporary smoke user was deleted afterward.

UI-POLISH-028 tested:

- Cleaned up the client sub-account invite modal after the shared layout drawer compiled-hook pass.
- The sub-account page now uses compiled `data-modal-open`, `data-modal`, and `data-modal-close` hooks instead of Alpine `x-data`, `x-show`, and `@click` expressions for opening and closing the invite modal.
- The compiled modal controller updates ARIA hidden state, locks body scroll while open, closes on cancel/overlay/Escape, and focuses the first visible form control instead of the hidden CSRF field.
- Added sub-account route/UI regression coverage proving the page renders the compiled modal hooks and no longer renders the old Alpine modal state.
- Verification passed: focused sub-account regression with 1 test / 15 assertions, focused route-placeholder suite with 29 tests / 286 assertions, full suite passed with 187 tests / 1058 assertions, `npm run build` passed, production npm audit passed, touched sub-account/app JS scan passed, `git diff --check` passed, and Chromium invite-modal smoke confirmed initial/open/cancel/Escape states, visible-field focus placement, no horizontal overflow, and no console/CSP errors. The temporary smoke user was deleted afterward.

UI-POLISH-029 tested:

- Cleaned up the legacy navigation menu/dropdown after the client sub-account invite-modal compiled-hook pass.
- The legacy navigation view now uses compiled `data-legacy-navigation`, `data-navigation-toggle`, `data-navigation-menu`, `data-dropdown`, `data-dropdown-toggle`, and `data-dropdown-menu` hooks instead of Alpine `x-data`, `@click`, and `:class` expressions for the mobile menu and user dropdown.
- The compiled controller updates ARIA expanded state, toggles the responsive menu icons, closes the menu on Escape/desktop resize, and closes dropdowns on Escape or outside click.
- Extended legacy navigation route/UI regression coverage proving the view renders the compiled hooks, keeps logout as a semantic POST submit button, and no longer renders the stale Alpine navigation syntax.
- Verification passed: focused legacy navigation regression with 1 test / 17 assertions, focused route-placeholder suite with 29 tests / 298 assertions, full suite passed with 187 tests / 1070 assertions, `npm run build` passed, production npm audit passed, touched navigation/app JS scan passed, `git diff --check` passed, and Chromium CDP harness smoke confirmed initial closed states, hook-based open/close, Escape close, outside-click dropdown close, no horizontal overflow, and no page console errors.

UI-POLISH-030 tested:

- Cleaned up the admin product create/edit pricing visibility controls after the legacy navigation menu/dropdown compiled-hook pass.
- The product pricing panels now use compiled `data-pricing-config`, `data-pricing-type`, and `data-pricing-visible` hooks instead of Alpine `x-data`, `x-show`, and `x-model` expressions for free/one-time/recurring section visibility.
- The compiled controller initializes first-paint visibility, updates ARIA hidden state, and toggles the paid, recurring, and one-time sections when the payment type changes.
- Added product pricing route/UI regression coverage proving both create and edit screens render the compiled hooks and no longer render the stale Alpine pricing syntax.
- Verification passed: focused product pricing regression with 1 test / 28 assertions, focused route-placeholder suite with 30 tests / 326 assertions, full suite passed with 188 tests / 1098 assertions, `npm run build` passed, production npm audit passed, touched product/app JS scan passed, route list for admin product routes passed under PHP 8.3, `git diff --check` passed, and Chromium CDP smoke confirmed create/edit pricing toggles for recurring/free/one-time states, no stale inline markers, no console problems, and no mobile horizontal overflow. The temporary smoke user, product, and session rows were deleted afterward.

UI-POLISH-031 tested:

- Cleaned up the shared Breeze-style profile modal and saved-status interactions after the admin product pricing compiled-hook pass.
- The shared modal/dropdown components and profile delete-account flow now use compiled `data-modal`, `data-modal-open`, `data-modal-close`, `data-dropdown`, and `data-auto-dismiss` hooks instead of Alpine `x-data`, `x-show`, `x-on`, `@click`, and transition directives.
- Removed unused Alpine imports and packages from the Vite bundle after the source scan confirmed no active view code depends on Alpine.
- Added profile route/UI regression coverage proving the profile page renders compiled modal/status hooks and no longer renders stale Alpine syntax.
- Verification passed: focused profile modal/status regression with 1 test / 18 assertions, full profile suite with 7 tests / 50 assertions, focused route-placeholder suite with 30 tests / 326 assertions, full suite passed with 189 tests / 1116 assertions, `npm run build` passed, production npm audit passed, source scan found no active Alpine directives or package references outside regression assertions, `git diff --check` passed, and Chromium CDP profile-modal smoke confirmed closed/open/close states, password-field focus, no stale Alpine markers, no console problems, and no mobile overflow. A testing-schema reset was needed after an initial parallel suite run collided on the shared `whmcs_test` database; the temporary smoke user, browser profile, server, and Chromium process were cleaned up afterward.

UI-POLISH-032 tested:

- Cleaned up the admin invoice show manual-payment panel after the shared profile modal/status pass.
- The panel no longer posts to `action="#"`; it now submits named `amount`, `gateway`, and `transaction_id` fields to `admin.invoices.payments.store`.
- Added `Admin\InvoiceController::recordPayment()` to record full offline payments through `InvoicePaymentCompletionService::recordVerifiedPayment()`, preserving the existing transaction, paid-date, and paid-lifecycle path.
- Partial manual payments are rejected without marking the invoice paid or creating a transaction because partial payment workflow is not supported.
- Verification passed: focused admin manual-payment suite with 2 tests / 12 assertions, focused invoice show/settings regression with 1 test / 22 assertions, admin invoice route list under PHP 8.3, source scan found no remaining `action="#"`, `href="#"`, inline handlers, JavaScript URLs, or Alpine directives in `resources/views`, and the full verification pass was run after tracking updates. The testing schema was reset after an initial parallel suite collision on the shared `whmcs_test` database.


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
- `app/Http/Controllers/Client/PaymentController.php`: AUD-002/AUD-003/AUD-010 tested gateway routing and callback verification; Easypaisa is no longer exposed until its signed contract is implemented.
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
- `docs/STAGING_TEST_MATRIX.md`: AUD-035 records the CI/staging matrix and evidence fields; `npm run audit:staging-matrix` and `StagingTestMatrixTest` guard it. Provider drills remain external-staging work under their linked audit IDs.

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

Run external staging-provider validation for WHM/cPanel, registrar, PayPal, and JazzCash with real non-production credentials.

Reason: AUD-001 through AUD-047, BLOCKER-001, BLOCKER-003, BLOCKER-004, GAP-005, and the Missing Before UI registrar read-path hardening are fixed/tested locally, and BLOCKER-002 has a local harness. Production launch remains gated by staging provider integrations, supervised queue workers, scheduled backups, and restore drills with real non-production credentials.
