# PodiumPanel Community Edition

Open-source hosting billing and client management for teams that want an inspectable, extensible operations surface.

PodiumPanel Community Edition is a self-hosted alternative to WHMCS for managing hosting services, customers, billing, domains and support workflows. It is a Laravel application built by [HostingPodium](https://hostingpodium.com/), with source-level coverage for client and service operations, domain workflows, billing and invoices, support ticketing, provisioning adapters, API contracts, webhooks and guarded module extensions.

This release is v1.0.0-beta.3. It is a pre-release for local evaluation and controlled staging. It does not claim full WHMCS feature parity, production readiness, provider certification, security certification, performance benchmarks or customer counts.

## Authentic product screenshots

These screenshots were captured from the working application in a disposable local demonstration instance. Every record is synthetic: fictional HostingPodium identities, reserved `.example` domains, documentation-only IP ranges and non-production demonstration values. No populated demo database is distributed.

### Administrator Panel

<table>
  <tr>
    <td><a href="docs/screenshots/admin-dashboard.png"><img src="docs/screenshots/admin-dashboard.png" alt="Administrator dashboard" width="250"></a><br><sub>Dashboard</sub></td>
    <td><a href="docs/screenshots/admin-customers.png"><img src="docs/screenshots/admin-customers.png" alt="Customer management" width="250"></a><br><sub>Customer management</sub></td>
    <td><a href="docs/screenshots/admin-products.png"><img src="docs/screenshots/admin-products.png" alt="Hosting products" width="250"></a><br><sub>Hosting products</sub></td>
    <td><a href="docs/screenshots/admin-invoices.png"><img src="docs/screenshots/admin-invoices.png" alt="Billing and invoices" width="250"></a><br><sub>Billing and invoices</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/admin-domains.png"><img src="docs/screenshots/admin-domains.png" alt="Domain management" width="250"></a><br><sub>Domain management</sub></td>
    <td><a href="docs/screenshots/admin-support.png"><img src="docs/screenshots/admin-support.png" alt="Support tickets" width="250"></a><br><sub>Support tickets</sub></td>
    <td><a href="docs/screenshots/admin-servers.png"><img src="docs/screenshots/admin-servers.png" alt="Server management" width="250"></a><br><sub>Server and integration management</sub></td>
    <td></td>
  </tr>
</table>

### Customer Panel

<table>
  <tr>
    <td><a href="docs/screenshots/customer-dashboard.png"><img src="docs/screenshots/customer-dashboard.png" alt="Customer dashboard" width="250"></a><br><sub>Dashboard</sub></td>
    <td><a href="docs/screenshots/customer-services.png"><img src="docs/screenshots/customer-services.png" alt="Hosting services" width="250"></a><br><sub>Hosting services</sub></td>
    <td><a href="docs/screenshots/customer-domains.png"><img src="docs/screenshots/customer-domains.png" alt="Customer domain management" width="250"></a><br><sub>Domain management</sub></td>
    <td><a href="docs/screenshots/customer-invoices.png"><img src="docs/screenshots/customer-invoices.png" alt="Customer invoices" width="250"></a><br><sub>Invoices</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/customer-support.png"><img src="docs/screenshots/customer-support.png" alt="Customer support center" width="250"></a><br><sub>Support tickets</sub></td>
    <td><a href="docs/screenshots/customer-order-workflow.png"><img src="docs/screenshots/customer-order-workflow.png" alt="New service order workflow" width="250"></a><br><sub>Order workflow</sub></td>
    <td><a href="docs/screenshots/customer-account-security.png"><img src="docs/screenshots/customer-account-security.png" alt="Account security settings" width="250"></a><br><sub>Account settings and security</sub></td>
    <td></td>
  </tr>
</table>

The public landing page includes the same screenshots in an interactive gallery. Screenshots are presentation evidence for the current beta, not a claim of complete WHMCS parity.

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
- [HostingPodium Open Source Roadmap](https://github.com/users/AmirMehmood45/projects/1)
- [HostingPodium](https://hostingpodium.com/)
- [Podium Panel case study](https://hostingpodium.com/showcase/podium-panel/)
- [HostingPodium AI](https://ai.hostingpodium.com)
- [AIRFMS](https://hostingpodium.com/showcase/airfms/)
- Support: [support@hostingpodium.com](mailto:support@hostingpodium.com)

## Optional professional services

PodiumPanel Community Edition remains free under the Apache License 2.0. HostingPodium can optionally provide paid engineering time for installation, advanced server configuration, scoped WHMCS migration assistance, branding, integrations, managed hosting and maintenance, or enterprise customization.

Starting prices and scope boundaries are listed on the [PodiumPanel professional services section](https://hostingpodium.com/showcase/podium-panel/#podiumpanel-professional-services). Prices are introductory USD starting points and complex requirements are assessed before quotation. Professional services are optional and do not restrict access to the Community Edition.

## License

PodiumPanel Community Edition is released under the [Apache License, Version 2.0](LICENSE). Laravel and other dependencies retain their own licenses; review dependency notices when redistributing dependency artifacts.
