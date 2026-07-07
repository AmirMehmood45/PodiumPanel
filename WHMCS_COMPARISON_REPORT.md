# WHMCS Comparison Report

Date: 2026-07-04  
Scope: Current repository only. No external WHMCS claims beyond standard WHMCS-level hosting/business automation expectations.  
Rule applied: Features are not marked complete unless verified through code, route/UI/database/test evidence where applicable.

## Commands Run

| Command | Result |
|---|---|
| `git status --short` | Dirty working tree already existed before this audit; no destructive commands run. |
| `php -v` | PHP `8.2.12`; incompatible with Composer platform requirement. |
| `php artisan route:list --compact` | Failed because dependencies require PHP `>=8.3.0`. |
| `/usr/bin/php8.3 artisan route:list` | Passed; 289 routes registered. |
| `/usr/bin/php8.3 artisan test` | Passed; 274 tests, 2633 assertions. |
| `/usr/bin/php8.3 artisan deploy:check-production` | Passed after production-safe local env/config fixes. |
| `/usr/bin/php8.3 artisan deploy:launch-readiness` | Passed local launch gates; warned that external staging evidence is still required. |
| `/usr/bin/php8.3 artisan deploy:validate-staging-evidence` | Registered and rejects the checked-in pending evidence log until real staging rows are completed. |
| `/usr/bin/php8.3 artisan deploy:validate-staging-providers --require-credentials` | Failed/pending: WHM/cPanel, registrar, PayPal, JazzCash credentials missing; Stripe ready; Easypaisa disabled. |
| `npm run build` | Passed; Vite production assets built. |
| `npm run audit:staging-matrix` | Passed; CI/staging acceptance matrix is recorded and guarded. |
| `rg`, `find`, `sed`, `nl -ba` inspections | Read-only review of routes, controllers, services, migrations, tests, config, and views. |

## Table 1: Executive Verdict

| Category | Current app status | WHMCS expectation | Gap severity | Evidence from repo | Final verdict |
|---|---|---|---|---|---|
| Internal production-ready WHMCS replacement | Local launch gates pass; external staging gates remain | Stable billing, provisioning, domains, payments, security, backups, provider validation | High | `deploy:launch-readiness` passes locally, but required staging provider evidence is still pending | Ready after staging validation |
| Public commercial WHMCS competitor | Broad MVP surface, not commercial parity | Mature product, ecosystem, marketplace, multiple registrars/modules, polished UX | Critical | Versioned API, outbound webhooks, and local module contract exist; no marketplace/install ecosystem | Not competitive today |
| Hosting automation | WHM/cPanel create/suspend/unsuspend/terminate exists | Reliable module actions, retries, queue visibility, audit trail | Medium | `ModuleActionService`, `ModuleActionController`, `module_actions` migration, lifecycle/automation tests | Retryable and audited locally; provider validation missing |
| Billing and invoices | Implemented and tested for core flows | Full lifecycle, taxes, credits, partials, refunds, statements | Medium | `AdminInvoiceManualPaymentTest`, `InvoicePaymentCompletionService` | Usable but not accounting-complete |
| Domains | Namecheap-focused, many controls, fail-closed safety | Multi-registrar, EPP, transfers, renewals, DNS, sync at scale | Medium | `DomainRegistrationService`, domain renewal/safety tests | Partial |
| Payments | Stripe, PayPal, JazzCash paths; Easypaisa fail-closed; manual full payment | Multiple production gateways, callbacks/webhooks, refunds/reconciliation | High | `PaymentController`, `PaymentGatewayCallbackTest` | Partial |
| Deployment readiness | Local launch gates pass; staging gates remain | Clean production config and verified external integrations | Critical | `deploy:launch-readiness`, `deploy:validate-staging-providers --require-credentials` | No production traffic until staging evidence |

## Table 2: Feature-by-Feature Comparison

| Area | WHMCS capability | Our app capability | Verified evidence: files/routes/tests | Status | Risk | Required action |
|---|---|---|---|---|---|---|
| Client management | Client CRUD, profiles, groups, exports | Admin list/show/export/bulk; no admin create/edit/delete routes | `routes/web.php`, `ProductionRoutePlaceholderTest` | Partial | Admin ops gap | Add controlled client create/edit lifecycle |
| Products/services | Product catalog, pricing, service records | Product CRUD; service ordering and service views | `routes/web.php`, product/service controllers | Partial | Limited catalog depth | Finish addons/options UI/logic |
| Orders | True order records, fraud/review lifecycle | Services are treated as pending orders; `orders` table unused | `2026_06_22_170600_create_orders_table.php`, dashboard stats | Missing | High | Implement real Order model/controllers/statuses |
| Invoices | Create, edit, PDF, share, bulk, status | Implemented; tests pass | `AdminInvoiceManualPaymentTest`, invoice routes | Partial | Manual/accounting gaps | Add immutable invoice audit and adjustment rules |
| Payments | Gateway payments, callbacks, stored cards | Stripe/PayPal/JazzCash flows, signed webhook/IPN ingress, Easypaisa disabled | `PaymentController`, `PaymentWebhookController`, `PaymentGatewayCallbackTest` | Partial | Provider readiness | Run live sandbox callbacks/webhooks |
| Partial payments / credits | Credits, deposits, partial application | Credit balance, bulk credit payment, and partial invoice payment balance model are implemented locally | `CreditBalanceLedgerTest`, `AdminInvoiceManualPaymentTest`, `ProvisioningServiceTest`, `BulkInvoiceStripePaymentTest` | Local complete | Settlement/reconciliation depth still below WHMCS | Validate external settlement and reconciliation workflows |
| Refunds / reconciliation | Gateway refunds, transaction reconciliation | Stripe/PayPal refund calls are wired locally before credit-note mutation; refund rows link to original transactions and reports show gateway settlement/refund reconciliation; sandbox drills still missing | `PaymentRefundService`, `Admin\Api\InvoiceController::refund`, `ReportController`, `InvoiceAdjustmentAuditTest` | Needs staging validation | High | Run Stripe/PayPal sandbox refund drills and reconcile against provider exports |
| Recurring billing | Generate renewals, due dates, late fees, auto capture | Daily automation and service renewal invoices exist | `DailyAutomation.php`, billing tests | Partial | Schedule/provider dependency | Validate scheduler/queues in staging |
| Domain registration / renewal / transfer | Register/renew/transfer/sync/DNS/EPP | Namecheap implementation, transfer lifecycle tracking, client transfer invoice flow, fail-closed manual adapter, and local safety tests | `DomainRegistrationService.php`, `ManualRegistrarProvider`, `RegisterPaidDomain`, domain transfer tests | Needs staging validation | Automated registrar writes still need sandbox evidence | Verify live sandbox transfer/status polling and add fully automated registrar adapters as business needs require |
| WHM/cPanel provisioning | Create accounts, packages, SSO, sync | WHM API wrapper, mock tests, sync accounts | `WhmProvisioningService.php`, lifecycle tests | Partial | Real server unverified | Run WHM staging drills |
| Suspension / unsuspension / termination | Manual and automatic lifecycle | Manual routes/tests and daily automation | `routes/web.php`, `AdminClientServiceLifecycleTest` | Partial | External module failure | Add retries/queue status/operator recovery |
| Upgrade / downgrade | Product change, proration, module change package | Explicitly not published | `ProductionRoutePlaceholderTest` | Missing | High | Build upgrade/downgrade/proration flow |
| Support tickets / knowledgebase | Tickets, replies, departments, attachments, KB, SLA/escalation | Client/admin tickets, controlled departments, SLA due tracking, assignment, escalation, AI drafts, KB routes | `routes/web.php`, ticket tests, `SupportTicketWorkflowTest` | Local complete | Mail-provider delivery still unvalidated | Validate email piping/provider delivery and broader public support acceptance |
| Admin dashboard / reporting | Revenue, operations, reports | Dashboard stats plus admin MRR, churn/lost-MRR, A/R aging, tax, product revenue, client cohort, billed-client tax jurisdiction, gateway settlement, imported provider settlement reconciliation, ledger reconciliation, provider refund rows, and CSV exports | `AdminReportService`, `ReportController`, report view/tests | Partial | Real provider settlement files and finance policy sign-off remain | Validate against real provider settlement exports and finance policy |
| Client portal | Services, domains, invoices, funds, tickets, API tokens | Core portal routes/views have deterministic render coverage, explicit control labels, mobile-safe invoice table wrapping, and service-detail WHM record parsing hardening | `routes/web.php` client group, `ClientPortalWorkflowTest` | Local complete | Full WCAG/manual keyboard certification still broader launch work | Keep browser/mobile/a11y checks in CI and complete public-launch accessibility review |
| Staff roles / permissions | Granular RBAC | Spatie roles and permissions, limited set | `InitialDataSeeder.php`, `routes/api.php` | Partial | Too coarse | Expand permission matrix |
| Security / CSRF / validation / authorization | CSRF, validation, authorization, 2FA, secure headers | Laravel validation, auth, 2FA routes, zero-trust API, headers | `routes/api.php`, controllers, middleware | Partial | Needs external security review | Run DAST/SAST and authz matrix tests |
| Email templates / notifications | Template system and event mail | Email templates, queued templated email, WhatsApp optional | `NotificationService.php`, `InitialDataSeeder.php` | Partial | Delivery not validated | Test real mail queue/provider |
| Payment gateways: PayPal, JazzCash, manual/bank | Production-ready gateways | PayPal/JazzCash code, manual full bank/cash | `PaymentController`, `AdminInvoiceManualPaymentTest` | Partial | Sandbox credentials missing | Complete sandbox/live certification |
| Registrar integration | Multiple registrar modules | Namecheap implementation plus documented registrar provider contract/registry and a fail-closed `manual` adapter; unsupported providers fail closed | `RegistrarProvider`, `RegistrarRegistry`, `ManualRegistrarProvider`, `REGISTRAR_PROVIDERS.md`, `DomainRegistrationService.php` | Local complete | Automated vendor breadth still limited | Validate Namecheap sandbox and add fully automated registrar adapters as business needs require |
| API / webhooks / module ecosystem | Public API, hooks, modules, marketplace | Versioned Sanctum API, outbound webhook subscriptions, and documented local module contract; no marketplace packaging | `routes/api.php`, `docs/openapi.yaml`, `WebhookEventService`, `ModuleContractService`, `Modules/ExamplePlugin` | Partial | Commercial ecosystem still missing installer/signing/marketplace depth | Build marketplace packaging and third-party install acceptance |
| Compliance / audit logs / accounting accuracy | Audit trails, immutable transactions, tax/accounting | Owen auditing, activity logs, transactions | `Invoice.php`, `DailyAutomation.php` | Partial | Financial audit risk | Add immutable ledger and reconciliation exports |
| UI polish / accessibility / mobile responsiveness | Mature responsive accessible UI | Tailwind responsive layout, compiled JS tests, core portal render assertions, local axe artifact evidence, brand-shell coverage, and tenant-boundary regressions | layouts/views, placeholder tests, `ClientPortalWorkflowTest`, `AccessibilityComplianceTest`, `CommercialTenantBoundaryTest` | Local complete | Human assistive-technology/deployed commercial QA still pending | Run public-launch staging keyboard, assistive-technology, and commercial browser QA |
| Test coverage | Broad regression and acceptance tests | 274 tests pass; CI/staging matrix is recorded and guarded; external integrations remain provider-validated separately | `/usr/bin/php8.3 artisan test`, `docs/STAGING_TEST_MATRIX.md` | Partial | Mock-heavy provider confidence until staging drills run | Execute matrix provider drills with non-production credentials |
| Deployment/staging readiness | Production config, queues, backups, credentials | Build, production config, encrypted backup restore drill, local launch-readiness gate, staging matrix guard, and staging evidence validator are in place; external credentials/evidence still pending | deployment commands, `docs/STAGING_TEST_MATRIX.md`, `docs/STAGING_EVIDENCE_LOG.md`, `docs/PRODUCTION_LAUNCH_CHECKLIST.md` | Needs staging validation | Critical external launch gates remain | Clear all launch gates with recorded staging evidence |

## Table 3: Production Readiness Gates

| Gate | Current status | Evidence | Required validation | Launch decision |
|---|---|---|---|---|
| PHP/runtime | Locally aligned for CLI; production runtime still must be confirmed | plain `php` now resolves to PHP 8.3.31 for this workspace user; `/usr/bin/php8.3` works | Server PHP/FPM/CLI all 8.3+ | Staging validation |
| Test suite | Passing | 274 tests, 2633 assertions; CI PHP/MySQL and staging-matrix guards configured | Remote CI must run after push/PR | Pass |
| Frontend build | Passing | `npm run build` succeeded | CI build artifact check | Pass |
| Production config | Passing locally | `deploy:check-production` and `deploy:launch-readiness` pass local production-safe config | Re-run in staging/production with real env values | Pass locally |
| Provider staging | Failing/pending | WHM, registrar, PayPal, JazzCash pending | Run staging validation with real sandbox credentials | Block |
| WHM provisioning | Mock-tested | Mockhost paths and lifecycle tests | Non-production cPanel create/suspend/unsuspend/terminate/SSO drill | Block |
| Registrar | Partial Namecheap | Fail-closed tests and Namecheap code | Sandbox register/renew/transfer/DNS/EPP test | Block |
| Payment gateways | Partial | JazzCash tests; Stripe/PayPal code | Real sandbox callback/webhook/reconciliation test | Block |
| Accounting | Partial | Credit/refund/manual payment tests | Ledger reconciliation, partial/refund policies, finance review | Block |
| Security | Partial | Auth/roles/CSRF via Laravel and tests | Authz matrix, penetration test, CSP/browser verification | Block |
| Accessibility/mobile | Locally tested | Responsive layout code plus axe artifact scan and render regressions | Human keyboard/assistive-technology QA on staging | Block for public launch |

## Table 4: Missing WHMCS-Level Commercial Features

| Feature | Why WHMCS has it | Current gap | Business impact | Priority |
|---|---|---|---|---|
| Real order lifecycle | Sales, fraud, provisioning approval | Implemented locally with first-class orders, fraud review, admin/client views, invoice/service links, owner scoping, staff workflow tests, and order operations reporting/export | External provisioning/payment launch evidence still required | Critical |
| Upgrade/downgrade | Hosting plan changes and proration | Implemented locally for same-cycle package changes with prorated invoices and WHM package-change retry safety | Staging WHM proof still required | Critical |
| Module marketplace | Extensibility drives WHMCS adoption | Local module contract and safe ExamplePlugin exist; marketplace installer/signing/distribution missing | Not ecosystem-ready | Critical |
| Multiple registrars | Hosts need provider choice | Namecheap automation plus fail-closed manual provider adapter | Automated registrar breadth remains limited | Medium |
| Gateway webhooks/IPN depth | Reliable async payment settlement | Signed Stripe, SDK-verifiable PayPal capture, and JazzCash IPN ingress is implemented locally with replay/conflict tests | Real provider webhook delivery still needs staging evidence | High |
| Accounting-grade ledger | Auditable money movement | Transactions exist, not full immutable ledger | Finance/compliance risk | High |
| Partial payment support | Common B2B payment behavior | Manual partial rejected | Operational limitation | Medium |
| Gateway refunds | Refunds must settle at provider | Manual negative transaction only | Cash mismatch risk | High |
| SLA/support operations | Support teams need queues/SLA/escalation | Ticket SLA timers, assignment, breached queue filtering, and escalation are implemented locally | Provider/email delivery and broader support acceptance still pending | Medium |
| Advanced reporting | MRR, churn, tax, aging, product revenue, client cohorts, tax jurisdictions, gateway settlement | Implemented locally with seeded fixture tests, imported settlement matching, ledger reconciliation, and CSV exports | Real provider settlement files still need staging/operator evidence | Medium |
| Product addons/options | Hosting configurability | Schema scaffolding only | Lost upsell/config flows | High |
| Public API/webhooks | Integrations and automation | Versioned API, outbound webhooks, and gateway webhook/IPN ingress exist locally; commercial acceptance and provider drills still pending | Weak developer ecosystem until staging evidence exists | High |
| Multi-tenant commercial polish | Compete as SaaS | Configured brand shell and account-owner tenant boundaries are covered locally; deployed manual commercial QA remains | Lower market confidence until staging/browser QA evidence exists | High |

## Final Answer

Can this replace WHMCS internally today? No. It is close to a focused internal MVP, but production configuration and real provider staging validation are still blocking.

Can this compete publicly with WHMCS today? No. The local commercial surface is much stronger, but registrar breadth, real provider evidence, operational launch proof, and independently verified deployed UX/accessibility remain blockers.

What must be done before production launch? Clear production configuration, run real staging drills for WHM/cPanel, registrar, PayPal, JazzCash, and Stripe, finish accounting/reconciliation policy, add acceptance tests around money/provisioning/domain flows, and complete security/accessibility verification.
