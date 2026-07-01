# Production Deployment Checks

Before enabling a commercial deployment, copy `.env.production.example`, replace every placeholder secret, review the CSP for the deployed frontend, and run:

```bash
/usr/bin/php8.3 artisan config:clear
/usr/bin/php8.3 artisan deploy:check-production
/usr/bin/php8.3 artisan migrate:status
/usr/bin/php8.3 artisan schedule:list
```

The deployment check must pass before traffic is routed to the app. It fails unsafe production settings including local environment mode, debug mode, non-HTTPS URLs, placeholder app keys, unencrypted or insecure session cookies, debug logging, synchronous queues, missing backup archive encryption, and an unreviewed or `unsafe-eval` CSP.

Production queue workers and the scheduler must be supervised outside PHP-FPM, for example with Supervisor or systemd. Backups must use a generated `BACKUP_ARCHIVE_PASSWORD`; store that password outside the application repository and include it in restore drills.
