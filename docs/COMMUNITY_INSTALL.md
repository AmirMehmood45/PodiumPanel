# PodiumPanel Community Edition — local installation

This guide is for local evaluation of the Community Edition release candidate. Use a disposable database and example configuration. Do not connect production credentials, customer records, real payment gateways or live provisioning servers during initial evaluation.

## Requirements

- PHP 8.3 or newer with the extensions required by Laravel and the Composer lockfile.
- Composer.
- Node.js 20 or newer and npm.
- MySQL/MariaDB or another database supported by the configured Laravel connection.
- A queue worker and scheduler for automated workflows.

## Install

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan storage:link

Set a disposable local database in .env. For a first administrator, set INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD to deployment-specific values; do not commit them. Then run:

    php artisan migrate
    php artisan db:seed
    npm install
    npm run build
    php artisan serve

Open the local URL printed by the artisan serve command. The public landing page does not require a seeded account. To exercise authenticated workflows, seed only disposable test data and review database/seeders/InitialDataSeeder.php before using it.

## Before connecting providers

1. Set APP_ENV=production, APP_DEBUG=false, a real APP_URL, secure session cookie settings and a reviewed CSP.
2. Replace every example credential and secret with deployment-specific values.
3. Configure queue workers, scheduler execution, mail delivery, backups and log rotation.
4. Validate provider sandboxes for WHM/cPanel, registrar, payment gateways and email before any production write operation.
5. Review the security configuration and run the test suite in the target runtime.

## Verification

    /usr/bin/php8.3 artisan test
    /usr/bin/php8.3 artisan route:list
    npm run build
    composer audit
    npm audit --omit=dev

The release candidate intentionally does not include production .env files, SQL dumps, customer data, historical backups, private keys, certificates, or internal audit reports.
