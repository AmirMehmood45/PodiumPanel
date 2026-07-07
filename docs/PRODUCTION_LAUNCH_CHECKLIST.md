# Production Launch Checklist

Owner: release engineering
Last updated: 2026-07-06
Scope: `AUD-036`

This checklist separates local launch blockers from staging evidence that requires real non-production provider credentials. A local run can pass only the repository-controlled gates. Production traffic remains blocked until every external staging row in `docs/STAGING_TEST_MATRIX.md` has recorded evidence.

## Local Gates

| Gate | Command or evidence | Current status |
|---|---|---|
| PHP runtime | `deploy:launch-readiness` checks PHP `8.3+` | Ready locally |
| Production configuration | `deploy:check-production` | Ready locally |
| Queue driver | `QUEUE_CONNECTION` must not be `sync` or `null` | Ready locally |
| Backup encryption | `BACKUP_ARCHIVE_PASSWORD` plus encrypted Spatie backup config | Ready locally |
| Frontend artifacts | `public/build/manifest.json` exists and no `*.map` files are published | Ready locally |
| CI guards | GitHub Actions runs PHP 8.3 PHPUnit, frontend build, staging matrix guard, and sourcemap policy | Ready locally |
| Deploy commands | `deploy:check-production`, `deploy:validate-staging-providers`, `deploy:probe-queue`, `deploy:verify-backup-restore`, and `deploy:validate-staging-evidence` are registered | Ready locally |
| Evidence log guard | `docs/STAGING_EVIDENCE_LOG.md` exists and `deploy:validate-staging-evidence` rejects pending/template rows | Guard ready locally; rows pending staging |

## External Staging Gates

These gates must still be proven outside the local workspace:

| Gate | Linked audit IDs | Required evidence |
|---|---|---|
| Provider credentials and read checks | `AUD-002` | `deploy:validate-staging-providers --require-credentials --run-read-checks` exits 0 after non-production credentials are configured |
| WHM/cPanel writes | `AUD-019`, `AUD-039` | Disposable account create, suspend, unsuspend, terminate, and SSO drill |
| Registrar writes | `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`, `AUD-040` | Namecheap sandbox register, renew, transfer, DNS, nameserver, lock, privacy, and contact drills |
| Payments and settlement | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | Stripe, PayPal, and JazzCash sandbox payment, webhook, refund, replay, and settlement reconciliation evidence |
| Queue, scheduler, and mail | `AUD-013`, `AUD-027`, `AUD-042` | Supervised worker probe, cron `schedule:run`, and provider-delivered mail evidence |
| Backup and rollback | `AUD-036`, `AUD-043` | Encrypted staging backup/restore drill, offsite destination/retention evidence, and rollback notes |
| Release evidence log | `AUD-036` | `docs/STAGING_EVIDENCE_LOG.md` rows are filled with redacted concrete evidence, `deploy:validate-staging-evidence` exits 0, and `deploy:launch-readiness --require-staging` exits 0 |
