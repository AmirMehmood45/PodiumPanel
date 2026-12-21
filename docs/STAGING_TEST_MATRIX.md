# Staging Test Matrix

Owner: release engineering
Last updated: 2026-07-06
Scope: `AUD-035`, `AUD-036`

This matrix separates local CI confidence from staging evidence that requires real non-production provider credentials. Local tests can prove contracts, idempotency, authorization, and fail-closed behavior. They cannot prove WHM/cPanel, registrar, payment, queue, mail, or backup provider behavior until staging credentials and drills are run.

## Evidence Rules

- Local CI evidence must be reproducible without external credentials.
- Provider readiness evidence must use non-production credentials only.
- Provider write drills must use disposable accounts, domains, invoices, and mailboxes.
- Any failed provider drill stays open in the linked audit item until logs and rollback notes are recorded.
- Production launch requires every `Launch gate` row below to be `Ready` or explicitly deferred with owner approval.

## CI Matrix

| Gate | Command | Evidence artifact | Required status |
|---|---|---|---|
| PHP 8.3 test suite | `php ./vendor/bin/phpunit -c phpunit.ci.xml` | GitHub Actions `PHP 8.3 Test Suite` job log | Required for every push/PR |
| MySQL migration boot | `php artisan migrate:fresh --force --env=testing` | GitHub Actions MySQL 8.4 service log | Required for every push/PR |
| Frontend build | `npm run build` | GitHub Actions `vite-build` artifact | Required for every push/PR |
| Production sourcemap guard | `find public/build -name '*.map' -print -quit` | GitHub Actions frontend job log | Required for every push/PR |
| Accessibility artifact scan | `npm run audit:a11y` | Local or CI job log after `AccessibilityComplianceTest` exports artifacts | Required before public release |
| Staging matrix guard | `npm run audit:staging-matrix` | GitHub Actions frontend job log | Required for every push/PR |
| Local launch readiness | `/usr/bin/php8.3 artisan deploy:launch-readiness` | Local release evidence log | Required before staging launch rehearsal |

## Provider Readiness Matrix

| Provider area | Audit IDs | Local contract tests | Staging credential/read command | Write or operational drill | Evidence to record |
|---|---|---|---|---|---|
| WHM/cPanel lifecycle | `AUD-002`, `AUD-019`, `AUD-039` | `tests/Feature/AdminClientServiceLifecycleTest.php`, `tests/Feature/ProvisioningServiceTest.php`, `tests/Feature/WhmTlsVerificationTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials --run-read-checks` | `/usr/bin/php8.3 artisan whm:test` plus create, suspend, unsuspend, terminate, and SSO against a disposable account | Redacted WHM host, package list read result, module action IDs, account username, rollback/termination confirmation |
| Registrar Namecheap sandbox | `AUD-002`, `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`, `AUD-040` | `tests/Feature/DomainRegistrarSafetyTest.php`, `tests/Feature/RegistrarProviderRegistryTest.php`, `tests/Feature/ProcessDomainRenewalsTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials --run-read-checks` and `/usr/bin/php8.3 artisan sync:tld-pricing` | Register, renew, transfer, nameserver, DNS, lock, privacy, and contact update drills in sandbox or documented unsupported-feature disables | Sandbox domain/order IDs, before/after local domain state, registrar response IDs, cleanup notes |
| Stripe payments | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | `tests/Feature/PaymentGatewayCallbackTest.php`, `tests/Feature/ClientInvoicePaymentStartTest.php`, `tests/Feature/BulkInvoiceStripePaymentTest.php`, `tests/Feature/AccountingLedgerTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials` | Checkout success/failure, duplicate replay, amount mismatch, currency mismatch, refund, and settlement reconciliation import | Test PaymentIntent/refund IDs, local transaction IDs, ledger export, reconciliation variance report |
| PayPal payments | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | `tests/Feature/InvoiceAdjustmentAuditTest.php`, `tests/Feature/AdminReportMetricsTest.php`, `tests/Feature/PaymentGatewayCallbackTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials` | Sandbox capture, failure, duplicate replay, refund, and settlement reconciliation import | PayPal capture/refund IDs, linked transaction IDs, reconciliation export |
| JazzCash payments | `AUD-009`, `AUD-041`, `AUD-048` | `tests/Feature/PaymentGatewayCallbackTest.php`, `tests/Feature/ClientInvoicePaymentStartTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials` | Sandbox signed success, failure, hash mismatch, duplicate replay, and settlement reconciliation import | JazzCash transaction IDs, hash validation log, local invoice/transaction state |
| Queue and scheduler | `AUD-013`, `AUD-042` | `tests/Feature/DeploymentQueueProbeTest.php`, `tests/Feature/ScheduledAutomationSafetyTest.php`, `tests/Feature/DailyAutomationTest.php` | `/usr/bin/php8.3 artisan deploy:probe-queue --timeout=60` | Supervisor-managed worker processes queued jobs; cron invokes `schedule:run`; overdue/service/domain jobs write expected audit records | Queue probe ID, worker process status, cron timestamp, relevant activity/module action rows |
| Mail delivery | `AUD-027` | `tests/Feature/EmailTemplateNotificationTest.php`, `tests/Feature/SupportTicketWorkflowTest.php` | Provider SMTP/API credential check in staging environment | Queue and deliver invoice, ticket reply, suspension, domain expiry, and password/auth messages to controlled inboxes | Mail provider message IDs, redacted recipients, queued job IDs |
| Backup and restore | `AUD-036`, `AUD-043` | `tests/Feature/ProductionConfigurationCheckTest.php`, `tests/Feature/BackupRestoreDrillCommandTest.php`, `tests/Feature/LaunchReadinessCommandTest.php` | `/usr/bin/php8.3 artisan deploy:launch-readiness --require-staging` and `/usr/bin/php8.3 artisan deploy:verify-backup-restore --restore-database=aud043_restore_staging --keep-backup` with staging-safe production-like env | Encrypted backup, restore into disposable database, offsite retention check, and rollback rehearsal with provider mutations disabled | Backup archive name, restore database name, checksum, restored table/migration counts, offsite destination/retention note, recovery notes |
| Release evidence log | `AUD-036` | `tests/Feature/StagingEvidenceValidationTest.php`, `tests/Feature/LaunchReadinessCommandTest.php` | `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` after all rows in `docs/STAGING_EVIDENCE_LOG.md` are updated from real staging drills | Validate every required launch evidence row before production traffic | Completed evidence keys, redacted provider records, local record IDs, rollback notes, owner/date values |

## Launch Gate Matrix

| Gate | Blocking audit IDs | Current local state | Staging requirement |
|---|---|---|---|
| Runtime PHP alignment | `AUD-003` | `/usr/bin/php8.3` is used for verified local commands; default `php` remains environment-dependent | Server CLI/FPM default PHP reports 8.3+ without explicit binary |
| Provider credentials | `AUD-002`, `AUD-036` | `deploy:launch-readiness` passes locally and warns when external credentials are not enforced | `deploy:launch-readiness --require-staging` exits 0 |
| WHM writes | `AUD-019`, `AUD-039` | Local adapter and failure/retry flows are tested | Non-production create/suspend/unsuspend/terminate/SSO drill passes |
| Registrar writes | `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`, `AUD-040` | Fail-closed/dummy-local behavior and local lifecycle flows are tested | Sandbox write/read drill evidence recorded |
| Payment settlement | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | Local callback, refund, ledger, and report contracts are tested | Sandbox callback/webhook/refund/settlement reconciliation evidence recorded |
| Queue, scheduler, mail | `AUD-013`, `AUD-027`, `AUD-042` | Local command and queue-probe contracts are tested | Staging worker, cron, and mail-provider delivery evidence recorded |
| Backup and restore | `AUD-036`, `AUD-043` | Production config checks enforce backup settings; `deploy:launch-readiness` aggregates local launch gates; `deploy:verify-backup-restore` provides repeatable encrypted local restore evidence | Encrypted staging backup and restore drill evidence recorded |
| Release evidence log | `AUD-036` | `docs/STAGING_EVIDENCE_LOG.md` exists with required rows pending real staging evidence; `deploy:validate-staging-evidence` rejects pending/template rows | Evidence log rows are completed with redacted concrete records and `deploy:validate-staging-evidence` exits 0 |

## Required Evidence Log Fields

Each staging drill must append a note to `docs/STAGING_EVIDENCE_LOG.md`, the deployment evidence log, or the release ticket with:

| Field | Required content |
|---|---|
| Audit ID | One or more linked `AUD-###` values |
| Environment | Staging environment URL or host alias, never raw secrets |
| Command | Exact command or UI workflow used |
| Provider record | Redacted provider ID, response ID, or job ID |
| Local record | Related invoice, service, domain, ticket, transaction, ledger, or module-action ID |
| Result | Pass, fail, or blocked |
| Rollback | Cleanup performed or reason cleanup was not needed |
| Owner/date | Operator name and timestamp |

## Current Decision

`AUD-035` is complete locally when this document, `npm run audit:staging-matrix`, the PHP regression for this matrix, the CI job, and the full local suite pass. `AUD-036` has no remaining local blocker when `deploy:launch-readiness` passes locally and the evidence validator regressions prove pending rows fail, but it remains `Needs staging validation` until `deploy:launch-readiness --require-staging`, `deploy:validate-staging-evidence`, and the linked provider, queue, mail, backup, rollback, and runtime evidence are recorded.
