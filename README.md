# PodiumPanel Community Edition

Open-source hosting business management for teams that want an inspectable, extensible operations surface.

PodiumPanel Community Edition is a Laravel application built by [HostingPodium](https://hostingpodium.com/). The codebase currently covers client and service operations, domain workflows, billing and invoices, support ticketing, provisioning adapters, API contracts, webhooks and guarded module extensions.

This release is v1.0.0-beta.1. It is a pre-release for local evaluation and controlled staging. It does not claim production readiness, provider certification, security certification, performance benchmarks or customer counts.

## Screenshots

![PodiumPanel Community Edition desktop landing page](docs/images/podiumpanel-desktop.png)

![PodiumPanel Community Edition mobile landing page](docs/images/podiumpanel-mobile.png)

The landing page dashboard is a representative interface preview and contains no production data.

## Verified capabilities

- Client accounts, sub-accounts, service lifecycle controls and client portal workflows
- Product catalog, recurring invoices, payments, credits, adjustments and accounting ledger records
- Domain registration, transfer, renewal lifecycle and DNS management through provider adapters
- Support tickets, replies, departments, SLA fields and knowledgebase content
- cPanel/WHM provisioning adapter paths, queues and scheduled automation
- Sanctum-protected API contracts, webhooks and a guarded module marketplace
- Laravel authentication, role and permission middleware, two-factor checks, audit records and secure response headers

These are source-level and locally tested capabilities. External provider operations remain deployment-specific.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js 20 or newer and npm
- MySQL/MariaDB or another database supported by the configured Laravel connection
- A queue worker and scheduler for automated workflows

## Local installation

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan storage:link

Set a disposable local database and explicit initial administrator values in .env. Never commit .env or reuse production credentials. Then run:

    php artisan migrate
    php artisan db:seed
    npm install
    npm run build
    php artisan serve

The seeder creates an administrator only when INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD are explicitly set outside the test environment.

Full guidance is in [docs/COMMUNITY_INSTALL.md](docs/COMMUNITY_INSTALL.md).

## Configuration and provider safety

Provider integrations are disabled or fail closed until explicitly configured. The default examples use blank credentials, sandbox flags and dummy registrar values. The staging validation command performs no provider writes:

    /usr/bin/php8.3 artisan deploy:validate-staging-providers

WHM/cPanel, registrar, payment and mail staging remains unverified for this release. Validate each provider in a disposable non-production account before any production write operation.

## Security reporting

Do not disclose vulnerabilities in public issues. Email [support@hostingpodium.com](mailto:support@hostingpodium.com) with a concise description, affected component, reproduction steps and impact. Do not include credentials, customer data or private keys in a report. See [SECURITY.md](SECURITY.md).

## Contributing

Bug reports, security fixes, documentation improvements and focused feature proposals are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md), run the local verification commands and keep secrets, customer data, generated runtime files and production artifacts out of commits.

## Project links

- [PodiumPanel GitHub repository](https://github.com/AmirMehmood45/podiumpanel)
- [HostingPodium](https://hostingpodium.com/)
- [Podium Panel case study](https://hostingpodium.com/showcase/podium-panel/)
- [HostingPodium AI](https://ai.hostingpodium.com)
- [AIRFMS](https://hostingpodium.com/showcase/airfms/)
- Support: [support@hostingpodium.com](mailto:support@hostingpodium.com)

## License

PodiumPanel Community Edition is released under the [Apache License, Version 2.0](LICENSE). Laravel and other dependencies retain their own licenses; review dependency notices when redistributing dependency artifacts.
