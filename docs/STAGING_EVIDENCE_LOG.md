# Staging Evidence Log

Owner: release engineering
Last updated: 2026-07-06
Scope: `AUD-036` external launch evidence

Record only redacted provider identifiers, local record IDs, commands, rollback notes, and owner/date values. Do not store secrets, full tokens, card data, customer private data, raw backup passwords, or unredacted provider credentials in this file.

`deploy:validate-staging-evidence` requires every row below to have `Result` set to `Pass` and concrete evidence in every evidence field before production traffic is approved.

| Evidence key | Audit IDs | Environment | Command/workflow | Provider record | Local record | Result | Rollback | Owner/date | Notes |
|---|---|---|---|---|---|---|---|---|---|
| production-runtime | `AUD-003`, `AUD-036` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Confirm production CLI and FPM/web runtime report PHP 8.3+ without explicit `/usr/bin/php8.3`. |
| provider-read-checks | `AUD-002`, `AUD-036` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Run `deploy:validate-staging-providers --require-credentials --run-read-checks` after non-production provider credentials are configured, then run `deploy:launch-readiness --require-staging` after all evidence rows are complete. |
| whm-write-drill | `AUD-019`, `AUD-039` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Disposable cPanel account create, suspend, unsuspend, SSO, and terminate. |
| registrar-write-drill | `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`, `AUD-040` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Namecheap sandbox register, renew, transfer, DNS, nameserver, lock, privacy, and contact drills. |
| payment-settlement-drill | `AUD-009`, `AUD-012`, `AUD-041`, `AUD-048` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Stripe, PayPal, and JazzCash sandbox payment, webhook/IPN, refund, replay, and settlement reconciliation evidence. |
| queue-scheduler-mail | `AUD-013`, `AUD-027`, `AUD-042` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Supervised worker probe, cron `schedule:run`, and delivered provider mail evidence. |
| backup-restore-offsite-retention | `AUD-036`, `AUD-043` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Encrypted staging backup, disposable restore, checksum, offsite destination, and retention confirmation. |
| rollback-rehearsal | `AUD-036` | Pending | Pending | Pending | Pending | Pending | Pending | Pending | Rehearse rollback from the release artifact with provider mutations disabled or cleaned up. |

## Evidence Capture Rules

- Use non-production credentials and disposable provider objects only.
- Keep provider values redacted but specific enough to trace in provider consoles, for example `whm-acct: aud036-20260706`, `stripe_pi: pi_...1234`, or `backup: aud043-staging-20260706.zip`.
- Link local records by type and ID, for example `module_action: 91`, `invoice: 404`, `domain: 27`, `ledger_export: reports-20260706.csv`, or `release_ticket: REL-2026-07-06`.
- Rollback must state the cleanup actually performed, not the intended cleanup.
- Failed or partially completed drills stay `Pending` until rerun successfully with cleanup notes.
- Keep exactly one row per evidence key; update the existing row instead of adding a duplicate.
- Do not record raw secrets, env/credential assignments such as `PAYPAL_CLIENT_SECRET=...`, private keys, or card numbers; the validator rejects common unredacted secret-like patterns.
- Keep the required evidence labels in each completed row so the validator can verify traceability, for example `host:`, `php-fpm`, `whm:`, `namecheap:`, `stripe:`, `paypal:`, `jazzcash:`, `whm-acct:`, `namecheap-order:`, `stripe_pi:`, `paypal_capture:`, `jazzcash_tx:`, `queue_probe:`, `backup:`, `sha256:`, `restore_db:`, `release_artifact:`, and `release_ticket:`.
- Use a real ISO calendar date in every `Owner/date` cell, for example `ops 2026-07-06 04:45 PKT`.
