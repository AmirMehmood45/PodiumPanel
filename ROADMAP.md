# Repair Roadmap

Current phase: BLOCKER-004, Missing Before UI registrar hardening, client service/domain polish, admin service/invoice route polish, admin domain mobile-header polish, admin domain interaction cleanup, client service interaction cleanup, admin service terminate-confirmation cleanup, admin invoice bulk-action cleanup, client invoice bulk-selection cleanup, admin invoice manual-payment cleanup, shared currency-selector cleanup, legacy navigation logout cleanup, admin ticket bulk-action cleanup, admin product delete-confirmation cleanup, admin product pricing-form cleanup, shared profile modal/status cleanup, Alpine dependency removal, client sub-account removal-confirmation cleanup, client API token revocation-confirmation cleanup, admin client bulk-action cleanup, admin TLD pricing delete-confirmation cleanup, admin server index confirmation cleanup, miscellaneous admin destructive-action confirmation cleanup, admin domain filter submit cleanup, cPHulk management confirmation cleanup, client affiliate referral-copy cleanup, admin dashboard chart/link cleanup, admin invoice/settings compiled-hook cleanup, client invoice print cleanup, payment redirect auto-submit cleanup, CSP script policy hardening, shared layout mobile-drawer cleanup, client sub-account invite-modal cleanup, legacy navigation menu/dropdown cleanup, AUD-036 local launch-readiness gates, and AUD-036 staging evidence validator with row-specific provider-read labels, valid owner dates, duplicate evidence-row rejection, secret-like evidence rejection, and env-style secret assignment rejection are fixed/tested locally; launch still requires external staging-provider validation and completed evidence rows

## Final Readiness Decision 2026-07-02

Decision: **BLOCKER-004 and the Missing Before UI registrar read-path hardening are fixed/tested locally. UI polish can start. Production launch still waits on external staging-provider validation**.

Enterprise readiness score: **100/100 local readiness** after client service/domain polish, admin service/invoice shortcut cleanup, admin domain mobile-header polish, admin domain interaction cleanup, client service interaction cleanup, admin service terminate-confirmation cleanup, admin invoice bulk-action cleanup, client invoice bulk-selection cleanup, admin invoice manual-payment cleanup, shared currency-selector interaction cleanup, legacy navigation logout cleanup, admin ticket bulk-action cleanup, admin product delete-confirmation cleanup, admin product pricing-form cleanup, shared profile modal/status cleanup, Alpine dependency removal, client sub-account removal-confirmation cleanup, client API token revocation-confirmation cleanup, admin client bulk-action cleanup, admin TLD pricing delete-confirmation cleanup, admin server index confirmation cleanup, miscellaneous admin destructive-action confirmation cleanup, admin domain filter submit cleanup, cPHulk management confirmation cleanup, client affiliate referral-copy cleanup, admin dashboard chart/link cleanup, admin invoice/settings compiled-hook cleanup, client invoice print cleanup, payment redirect auto-submit cleanup, CSP script policy hardening, shared layout mobile-drawer cleanup, client sub-account invite-modal cleanup, and legacy navigation menu/dropdown cleanup.

The app is technically credible and close to an internal scoped hosting launch. Live registrar registration no longer sends placeholder contact payloads and now fails closed when validated contact data is incomplete. Dummy registrar read data is also confined to local/testing, and the latest client/admin polish removed remaining production-facing placeholder shortcuts from the covered management screens, fixed the admin domain transfer route order, moved the admin domain detail page's tab/row/toggle behavior out of inline handlers, moved client service cancellation/monitor confirmations onto compiled JS data hooks, moved the admin service terminate confirmation onto the same compiled JS confirmation hook, moved admin and client invoice bulk-selection behavior out of inline Blade, moved the admin invoice manual-payment panel from a dead placeholder form to the verified payment completion path, moved the shared currency selector onto the compiled submit-on-change hook, converted the legacy navigation logout links to semantic POST submit buttons, moved admin ticket bulk confirmation/select-all behavior onto compiled JS hooks, moved admin product deletion confirmation onto the compiled confirmation hook, moved admin product pricing visibility onto compiled JS data hooks, moved shared profile modal/status behavior onto compiled JS data hooks, removed Alpine from the frontend bundle, moved client sub-account removal confirmation onto the compiled confirmation hook, fixed client API token route names while moving token revocation confirmation onto the compiled confirmation hook, moved admin client bulk confirmation/select-all behavior onto compiled JS hooks, moved admin TLD pricing deletion confirmation onto the compiled confirmation hook, moved admin server sync/delete confirmations onto the compiled confirmation hook, moved miscellaneous admin destructive-action confirmations onto the compiled confirmation hook, moved the admin domain status filter onto the compiled submit-on-change hook, moved cPHulk management confirmations onto the compiled confirmation hook, moved client affiliate referral-copy behavior onto a compiled clipboard hook, moved the admin dashboard chart/ticket-link interactions onto compiled/chart-bundled markup, moved admin invoice print plus settings color sync interactions onto compiled hooks, moved standalone client invoice print-on-load behavior onto the compiled print hook, moved payment redirect auto-submit behavior onto a compiled submit-on-load hook, hardened the default CSP script policy after the compiled-script cleanup, moved the shared authenticated-layout mobile drawer onto compiled JS data hooks, moved the client sub-account invite modal onto compiled JS data hooks, and moved the legacy navigation menu/dropdown onto compiled JS data hooks. Production traffic must still wait for external staging-provider validation. It cannot be called a public WHMCS SaaS/commercial competitor.

Launch blockers:

- BLOCKER-001: Fixed/Tested. Paid suspended-service restoration now uses `ProvisioningService::unsuspendAccount()` and fails closed when WHM unsuspend fails.
- BLOCKER-002: Local validation harness implemented; external staging-provider validation remains pending real non-production WHM/cPanel, registrar, PayPal, and JazzCash credentials.
- BLOCKER-003: Fixed/Tested. Admin server-level cPHulk write actions now fail closed when WHM API responses fail instead of always reporting success.
- BLOCKER-004: Fixed/Tested locally. Registrar registration now uses validated user profile contact fields for registrant/admin/tech/billing contacts and refuses live provider calls when contact data is incomplete or invalid.

Missing Before UI rerun:

- Fixed/Tested locally. Dummy registrar reads for availability, registrar pricing, nameservers, DNS records, WHOIS contacts, email forwarding, and sync data are now limited to local/testing. Production-like environments with missing/dummy credentials return false/empty read results instead of placeholder provider data.

Gap triage:

- GAP-001: Can defer safely; staff can handle plan changes manually for internal launch.
- GAP-002: Can defer safely; require full invoice payment before automation.
- GAP-003: Can defer safely; use manual gateway refunds plus local records until gateway refund reconciliation is built.
- GAP-004: Locally improved through AUD-051; finance/compliance sign-off and provider settlement evidence remain manual/staging tasks before launch.
- GAP-005: Must fix now for production; fixed/tested by removing generated EPP placeholders and requiring registrar-confirmed codes.
- GAP-006: Not required for our internal WHMCS alternative; rely on cPanel AutoSSL/manual SSL process.
- GAP-007: Can defer safely; current manual-review policy blocks risky order creation.
- GAP-008: Can defer safely; broader notification logging/preferences remain roadmap.
- GAP-009: Locally improved through AUD-051; product revenue, client cohort, and billed-client tax jurisdiction reports now have CSV coverage.
- GAP-010: Required only for public SaaS competitor.
- GAP-011: Required only for public SaaS competitor.
- GAP-012: Required only for public SaaS competitor.
- GAP-013: Required only for public SaaS competitor; current scope is cPanel/WHM.
- GAP-014: Required only for public SaaS competitor; current scope is Namecheap-oriented.
- GAP-015: Required only for public SaaS competitor.
- GAP-016: Can defer safely; add observability before scale.
- GAP-017: Not required for our internal WHMCS alternative.
- GAP-018: Can defer safely.
- GAP-019: Can defer safely until data size requires search/indexing work.
- GAP-020: Required only for public SaaS competitor.

## Phase 1: Critical Broken / Orphaned Code

Goal: remove runtime crashes, missing route/method/class problems, dead UI, and unsafe abandoned artifacts before touching deeper billing behavior.

Primary audit IDs:

- AUD-004: Missing `App\Services\ProvisioningService` - tested with disposable MySQL test database.
- AUD-005: Broken scheduled `whmcs:daily` automation - tested with dry-run and current-schema invoice regressions.
- AUD-006: Suspension automation calls nonexistent `suspend()` - tested with command regressions.
- AUD-011: Admin service lifecycle actions are dead - tested with mocked provisioning lifecycle regressions.
- AUD-012: Admin service SSO calls nonexistent method - tested with mock WHM redirect and failure regressions.
- AUD-017: TLD sync writes wrong column - tested with mocked registrar pricing regressions.
- AUD-022: Wrong affiliate route name - tested with client nav Blade regression.
- AUD-023: Wrong free-service redirect route - tested with free service order regression.
- AUD-024: Ticket close does not close - tested with owned/unauthorized close regressions.
- AUD-025: Email piping writes nonexistent ticket column - tested with raw email command regressions.
- AUD-032: Domain migration rollback is wrong - tested with migration rollback regression.
- AUD-033: Example plugin disabled - tested with route absence regression.
- AUD-034: Root repair/test artifacts removed - tested with root artifact absence regression.
- AUD-035: Admin dashboard revenue growth placeholder replaced - tested with dashboard seeded-invoice regression.
- AUD-036: Report paid date consistency - tested with paid/unpaid transition regressions.
- AUD-039: Production-visible placeholder routes unpublished or implemented. (Tested)

Exit criteria:

- No route points to a missing controller method.
- No normal UI navigation points to missing route names.
- No scheduled command references missing classes/methods.
- No production-visible dead module/action remains without clear Deferred status.
- PHP lint and route list pass.

## Phase 2: Billing Correctness

Goal: make invoices, transactions, credits, taxes, discounts, refunds, payment gateway state, and reports financially correct.

Primary audit IDs:

- AUD-001: Mock payment route marks invoices paid - tested; client pay route no longer mutates invoice/payment/service state without verified completion.
- AUD-002: Orphan gateway flow.
- AUD-003: Local gateway callbacks lack verification.
- AUD-013: Missing invoice number column.
- AUD-015: Bulk invoice transaction/idempotency/provisioning issue - tested with per-invoice Stripe transaction IDs and paid-event regression.
- AUD-016: `balance` vs `credit_balance` - tested with canonical `users.balance`, merge/drop migration, add-funds, dashboard, and bulk credit regressions.
- AUD-018: Domain registration pricing collection - tested with priced and missing TLD order regressions.
- AUD-028: Unused tax/coupon/quote/payment-method models - tested with shared tax/coupon billing calculation, stored payment method auto-capture prerequisite, quote/payment model relationships, and focused billing catalog regressions.
- AUD-029: Currency accessors override stored value - tested with stored invoice, transaction, and product-pricing currency accessors preserved when the global currency setting changes.
- AUD-040: Scheduled stored-payment auto-capture marks invoices paid without a verified gateway charge. (Tested)
- AUD-045: Bulk account-credit invoice payment bypasses verified payment completion and paid listeners. (Tested)

Exit criteria:

- All payment state changes happen through verified, idempotent payment services. Domain renewal billing/payment policy remains tracked under AUD-041.
- Invoice totals are derived from item/tax/discount/credit rules.
- Transactions are immutable enough for audit and reporting.
- Reports reconcile with paid invoices.
- Billing tests cover successful, failed, duplicate, and unauthorized flows.

## Phase 3: WHM / cPanel Automation

Goal: make hosting account lifecycle reliable and safe.

Primary audit IDs:

- AUD-009: WHM TLS verification disabled.
- AUD-019: WHM account import omits required recurring amount. (Tested)

Exit criteria:

- Create/suspend/unsuspend/terminate/SSO work against staging WHM.
- Local service state only changes after successful WHM action.
- Failures are logged, audited, and visible to admin.
- Live production WHM actions require explicit confirmation and permission.

## Phase 4: Client / Support / Email Automation

Goal: make customer-facing workflows complete and trustworthy.

Primary audit IDs:

- AUD-024: Ticket close placeholder - tested.
- AUD-025: Email piping schema mismatch - tested.
- AUD-026: Email templates render and queue customer notifications - tested.
- AUD-027: AI support role labeling - tested with Spatie role prompt regression.
- Client-area checks from `TESTING_CHECKLIST.md`.

Exit criteria:

- Ticket lifecycle works from client and admin.
- Email templates render and send through queued mail - done for invoice generation, staff ticket replies, and service suspensions.
- Notification preferences are respected.
- Inbound email parsing creates ticket replies safely.

## Phase 5: Security Hardening

Goal: enforce permissions, protect sensitive actions, and reduce credential/payment/domain risk.

Primary audit IDs:

- AUD-020: Permissions not seeded. (Tested)
- AUD-021: API endpoints expose not implemented behavior. (Tested)
- AUD-030: Fraud protection fail-open policy. (Tested)
- AUD-009: WHM TLS, if not completed.
- AUD-010/AUD-037 verification work. (Verified)
- AUD-038 live schema/data verification. (Reconciled locally)
- AUD-044: Composer dependencies include known security advisories in Guzzle packages. (Tested)
- AUD-047: Production security defaults are enforced by deployment configuration checks. (Tested)
- AUD-043: Public API routes now use dedicated JSON controllers and stable route parameters. (Tested)

Exit criteria:

- Role/permission matrix is explicit and tested.
- Payment callbacks are signed/verified.
- Admin actions are CSRF-protected, audited, and authorized.
- Secrets/logs/backups/uploads are not tracked.
- DB/backup/scheduler status is verified; AUD-038 local schema drift is reconciled, with production backup/staging dry run still required before production DB changes.

## Phase 5.5: Operations and Scalability

Goal: make scheduled automation, queues, exports, and provider calls reliable at commercial scale.

Primary audit IDs:

- AUD-046: Scheduled automation lacks overlap protection, chunking, and single-server safety. (Tested)

Exit criteria:

- Scheduled commands use overlap/single-server safeguards appropriate to deployment topology.
- Large scheduled datasets are processed with chunking, cursors, or queued jobs.
- External provider calls are idempotent, retried safely, and observable.
- Queue workers, failed jobs, and cron runbooks are documented and tested.

## Phase 6: WHMCS-Level Polish

Goal: close product gaps and polish workflows after core safety is proven.

Candidate work:

- Upgrade/downgrade staging WHM package-change proof after local AUD-021/AUD-045 completion.
- AUD-031: Domain Premium DNS provider confirmation. (Tested)
- AUD-041: Scheduled domain auto-renewal can renew registrar domains before invoice/payment policy. (Tested)
- AUD-042: Domain DNS/contact/privacy/nameserver write paths still report success with dummy registrar credentials. (Tested)
- Domain lifecycle polish: renewals, transfer status, DNS/contacts/privacy/Premium DNS accuracy.
- Better reports and exports.
- Staff dashboards and operational queues.
- Client UX for invoices, services, domains, support, and notifications.
- Backup restore drills are executable locally through `deploy:verify-backup-restore`; staging/offsite rollback evidence remains launch work.
- Fraud/manual review queue.
- AUD-043: Public API routes use dedicated JSON controllers and stable route parameters. (Tested)
- Public API documentation, versioning, outbound webhooks, and gateway webhook/IPN ingress are implemented locally; broader WHMCS-level commercial integration acceptance and real provider webhook drills remain future product polish/staging work.

Exit criteria:

- App can be honestly positioned as a WHMCS alternative for the specific business scope.
- Production runbooks exist for payments, domains, WHM, backups, and incident response.
- Critical and High audit findings are Fixed, Tested, and Verified or explicitly Deferred with business sign-off.

## Final Coverage Verification Addendum

Added on 2026-06-30 after comparing tracking files against routes, controllers, models, migrations, database status, views, middleware, commands, services, WHM/cPanel, registrar/domain, payment, email, admin, and client areas.

Tracked IDs from this addendum:

- AUD-039: route/controller placeholders no longer exposed. (Tested)
- AUD-040: scheduled stored-payment auto-capture was not gateway-verified; fixed and tested on 2026-06-30.
- AUD-041: scheduled domain auto-renewal can bypass billing/payment policy. (Tested)
- AUD-042: auxiliary registrar writes can return dummy success. (Tested fail-closed outside local/testing)
- AUD-043: remaining public API routes now use dedicated JSON controllers and stable route parameters. (Tested)

## Final Enterprise Readiness Audit Addendum

Added on 2026-06-30 in `ENTERPRISE_READINESS_AUDIT.md`.

Enterprise decision: not production ready and not ready to market as a commercial WHMCS alternative.

Enterprise readiness score: 38/100.

Additional pending IDs:

- AUD-044: Composer dependency advisories in installed Guzzle packages. (Tested)
- AUD-045: account-credit payment lifecycle bypass. (Tested)
- AUD-046: scheduled automation scaling/overlap risk. (Tested)
- AUD-047: production security defaults enforced by deployment configuration checks. (Tested)

Next issue to address: external staging-provider drills before production launch. Queue-worker probe tooling and local backup/restore rehearsal are in place; WHM/cPanel, registrar, and payment-provider drills still require non-production credentials.
