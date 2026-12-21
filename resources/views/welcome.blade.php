<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="PodiumPanel Community Edition — an open-source control plane for hosting operations, billing and support.">
        <meta name="theme-color" content="#071629">
        <title>PodiumPanel Community Edition | HostingPodium</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="community-page">
        <a class="community-skip-link" href="#main-content">Skip to content</a>
        <header class="community-header">
            <div class="community-container community-nav-wrap">
                <a class="community-brand" href="/" aria-label="PodiumPanel Community Edition home">
                    <img src="{{ asset('storage/logos/vW0vfoy9A328k7UOxhuE46pgzd8AOgqQrjIdJW7N.png') }}" alt="HostingPodium" width="176" height="96">
                    <span class="community-brand-divider" aria-hidden="true"></span>
                    <span class="community-brand-product">PodiumPanel<br><small>Community Edition</small></span>
                </a>
                <nav class="community-nav community-nav-desktop" aria-label="Primary navigation">
                    <a href="#showcase">Product tour</a><a href="#capabilities">Capabilities</a><a href="#security">Security</a><a href="#install">Install</a>
                </nav>
                <a class="community-nav-cta" href="#install">Get started <span aria-hidden="true">↗</span></a>
                <details class="community-mobile-menu">
                    <summary aria-label="Open navigation"><span></span><span></span><span></span></summary>
                    <nav class="community-nav" aria-label="Mobile navigation">
                        <a href="#showcase">Product tour</a><a href="#capabilities">Capabilities</a><a href="#security">Security</a><a href="#install">Install</a>
                    </nav>
                </details>
            </div>
        </header>

        <main id="main-content">
            <section class="community-hero">
                <div class="community-hero-grid" aria-hidden="true"></div><div class="community-orb community-orb-one" aria-hidden="true"></div><div class="community-orb community-orb-two" aria-hidden="true"></div>
                <div class="community-container community-hero-inner">
                    <div class="community-hero-copy">
                        <p class="community-eyebrow"><span class="community-live-dot" aria-hidden="true"></span> Open-source hosting operations</p>
                        <h1>Open-source hosting billing <span>and client management.</span></h1>
                        <p class="community-hero-lede">A self-hosted alternative to WHMCS for managing hosting services, customers, billing, domains and support workflows — with the source available to inspect and extend.</p>
                        <div class="community-hero-actions"><a class="community-button community-button-primary" href="#install">Explore installation <span aria-hidden="true">→</span></a><a class="community-button community-button-quiet" href="https://hostingpodium.com/showcase/podium-panel/" target="_blank" rel="noreferrer">Read the case study <span aria-hidden="true">↗</span></a></div>
                        <div class="community-hero-meta" aria-label="Project metadata"><span><strong>PHP 8.3+</strong> runtime</span><span><strong>Laravel</strong> application core</span><span><strong>Apache-2.0</strong> licensed</span></div>
                    </div>
                    <div class="community-product-shot community-authentic-shot" aria-label="Authentic PodiumPanel customer dashboard screenshot">
                        <div class="community-shot-glow" aria-hidden="true"></div>
                        <figure class="community-authentic-frame">
                            <img src="{{ asset('screenshots/customer-dashboard.png') }}" alt="PodiumPanel customer dashboard showing services, invoices and support activity" width="1440" height="1000">
                            <figcaption><span aria-hidden="true">●</span> Authentic local demonstration screen · fictional data only</figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <section class="community-trust-strip" aria-label="Project highlights"><div class="community-container community-trust-grid"><span>Built by <a href="https://hostingpodium.com/" target="_blank" rel="noreferrer">HostingPodium</a></span><span class="community-trust-separator" aria-hidden="true"></span><span>Designed for inspectable operations</span><span class="community-trust-separator" aria-hidden="true"></span><span>Licensed under Apache License 2.0</span></div></section>

            <section class="community-section community-section-light community-showcase" id="showcase">
                <div class="community-container">
                    <div class="community-section-heading"><div><p class="community-kicker">Authentic product tour</p><h2>See the working panels behind the promise.</h2></div><p>Every image below was captured from the local Laravel application with synthetic HostingPodium demonstration records. Nothing is a product mockup.</p></div>
                    <div class="community-gallery" data-gallery>
                        <div class="community-gallery-switcher" role="tablist" aria-label="Choose a product area">
                            <button type="button" class="community-gallery-switch active" role="tab" aria-selected="true" data-gallery-group-button="admin">Administrator Panel</button>
                            <button type="button" class="community-gallery-switch" role="tab" aria-selected="false" data-gallery-group-button="customer">Customer Panel</button>
                        </div>
                        <div class="community-gallery-layout">
                            <figure class="community-gallery-stage">
                                <div class="community-gallery-stage-window"><img id="community-gallery-image" src="{{ asset('screenshots/admin-dashboard.png') }}" alt="PodiumPanel administrator dashboard" width="1440" height="1000"></div>
                                <figcaption id="community-gallery-caption">Administrator dashboard · operational overview, revenue trend and support queue</figcaption>
                            </figure>
                            <div class="community-gallery-trays">
                                <div class="community-gallery-tray" data-gallery-tray="admin" role="tabpanel" aria-label="Administrator Panel screenshots">
                                    <button type="button" class="community-gallery-thumb active" data-gallery-image="{{ asset('screenshots/admin-dashboard.png') }}" data-gallery-alt="PodiumPanel administrator dashboard" data-gallery-caption="Administrator dashboard · operational overview, revenue trend and support queue"><img src="{{ asset('screenshots/admin-dashboard.png') }}" alt="" loading="lazy"><span>Dashboard</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-customers.png') }}" data-gallery-alt="PodiumPanel customer management screen" data-gallery-caption="Customer management · client records, status and account actions"><img src="{{ asset('screenshots/admin-customers.png') }}" alt="" loading="lazy"><span>Customers</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-products.png') }}" data-gallery-alt="PodiumPanel hosting product catalog" data-gallery-caption="Product catalog · hosting plans, domain products and recurring pricing"><img src="{{ asset('screenshots/admin-products.png') }}" alt="" loading="lazy"><span>Products</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-invoices.png') }}" data-gallery-alt="PodiumPanel administrator invoice list" data-gallery-caption="Billing and invoices · customer balances, due dates and payment status"><img src="{{ asset('screenshots/admin-invoices.png') }}" alt="" loading="lazy"><span>Invoices</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-domains.png') }}" data-gallery-alt="PodiumPanel domain management screen" data-gallery-caption="Domain management · registrar, renewal, privacy and status controls"><img src="{{ asset('screenshots/admin-domains.png') }}" alt="" loading="lazy"><span>Domains</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-support.png') }}" data-gallery-alt="PodiumPanel support ticket queue" data-gallery-caption="Support queue · priorities, departments, assignment and SLA status"><img src="{{ asset('screenshots/admin-support.png') }}" alt="" loading="lazy"><span>Support</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/admin-servers.png') }}" data-gallery-alt="PodiumPanel server management screen" data-gallery-caption="Server management · configured hosting nodes and integration status"><img src="{{ asset('screenshots/admin-servers.png') }}" alt="" loading="lazy"><span>Servers</span></button>
                                </div>
                                <div class="community-gallery-tray" data-gallery-tray="customer" role="tabpanel" aria-label="Customer Panel screenshots" hidden>
                                    <button type="button" class="community-gallery-thumb active" data-gallery-image="{{ asset('screenshots/customer-dashboard.png') }}" data-gallery-alt="PodiumPanel customer dashboard" data-gallery-caption="Customer dashboard · active services, invoices, support and monitoring"><img src="{{ asset('screenshots/customer-dashboard.png') }}" alt="" loading="lazy"><span>Dashboard</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-services.png') }}" data-gallery-alt="PodiumPanel customer hosting services" data-gallery-caption="Hosting services · active and pending services with lifecycle actions"><img src="{{ asset('screenshots/customer-services.png') }}" alt="" loading="lazy"><span>Services</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-domains.png') }}" data-gallery-alt="PodiumPanel customer domain management" data-gallery-caption="Domain management · registered domains, renewal dates and registrar status"><img src="{{ asset('screenshots/customer-domains.png') }}" alt="" loading="lazy"><span>Domains</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-invoices.png') }}" data-gallery-alt="PodiumPanel customer invoices" data-gallery-caption="Invoices · due dates, totals, status and invoice actions"><img src="{{ asset('screenshots/customer-invoices.png') }}" alt="" loading="lazy"><span>Invoices</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-support.png') }}" data-gallery-alt="PodiumPanel customer support center" data-gallery-caption="Support center · ticket history and new support request entry point"><img src="{{ asset('screenshots/customer-support.png') }}" alt="" loading="lazy"><span>Support</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-order-workflow.png') }}" data-gallery-alt="PodiumPanel customer new service order workflow" data-gallery-caption="Order workflow · choose a hosting plan and submit a service request"><img src="{{ asset('screenshots/customer-order-workflow.png') }}" alt="" loading="lazy"><span>Order flow</span></button>
                                    <button type="button" class="community-gallery-thumb" data-gallery-image="{{ asset('screenshots/customer-account-security.png') }}" data-gallery-alt="PodiumPanel customer account security settings" data-gallery-caption="Account security · profile, notification preferences, password and two-factor controls"><img src="{{ asset('screenshots/customer-account-security.png') }}" alt="" loading="lazy"><span>Account</span></button>
                                </div>
                            </div>
                        </div>
                        <p class="community-gallery-note">Screenshots are from a disposable local demonstration instance. Provider credentials, customer records and production databases are not included.</p>
                    </div>
                </div>
            </section>

            <section class="community-section community-section-light" id="capabilities">
                <div class="community-container">
                    <div class="community-section-heading"><div><p class="community-kicker">Inside the platform</p><h2>One operational surface for the work that repeats.</h2></div><p>These are the application areas currently represented in the codebase. Connect them to your own infrastructure and workflow.</p></div>
                    <div class="community-capability-grid">
                        <article class="community-capability-card"><div class="community-capability-icon blue">↗</div><h3>Client & service operations</h3><p>Client accounts, sub-accounts, service lifecycle actions and a focused portal for day-to-day hosting work.</p><span>Accounts · services · portals</span></article>
                        <article class="community-capability-card"><div class="community-capability-icon cyan">⌁</div><h3>Domains & DNS</h3><p>Domain ordering, transfers, renewal lifecycle and DNS management are organized around provider adapters.</p><span>Domains · transfers · DNS</span></article>
                        <article class="community-capability-card"><div class="community-capability-icon royal">▣</div><h3>Billing & invoices</h3><p>Recurring billing, adjustments, credits, transactions and payment gateway workflows live in the same system.</p><span>Invoices · payments · ledger</span></article>
                        <article class="community-capability-card"><div class="community-capability-icon sky">?</div><h3>Support & knowledge</h3><p>Ticket queues, replies, departments, SLA fields and knowledgebase content keep customer context close to operations.</p><span>Tickets · SLAs · knowledgebase</span></article>
                        <article class="community-capability-card"><div class="community-capability-icon blue">⌘</div><h3>Automation & provisioning</h3><p>Scheduled jobs and cPanel/WHM service adapters provide the foundation for controlled hosting automation.</p><span>Jobs · queues · WHM adapters</span></article>
                        <article class="community-capability-card"><div class="community-capability-icon cyan">{ }</div><h3>API & extensions</h3><p>Sanctum-protected API contracts, webhooks and a guarded module marketplace give teams room to extend the panel.</p><span>API · webhooks · modules</span></article>
                    </div>
                </div>
            </section>

            <section class="community-section community-section-deep" id="security">
                <div class="community-container community-security-layout">
                    <div class="community-security-intro"><p class="community-kicker community-kicker-cyan">Security architecture</p><h2>Controls you can read, test and own.</h2><p>Community Edition is shipped as application source, not a black box. The current architecture includes the following controls; production hardening still depends on your deployment and provider configuration.</p><a class="community-text-link" href="#release">See release qualification <span aria-hidden="true">→</span></a></div>
                    <div class="community-security-list">
                        <div class="community-security-item"><span class="community-number">01</span><div><h3>Authentication & access</h3><p>Laravel authentication, Sanctum API tokens, role/permission middleware, sub-account scopes and optional two-factor checks protect account surfaces.</p></div></div>
                        <div class="community-security-item"><span class="community-number">02</span><div><h3>Request protection</h3><p>CSRF protection remains enabled for browser forms, with narrow callback/webhook exemptions and signed guest invoice links.</p></div></div>
                        <div class="community-security-item"><span class="community-number">03</span><div><h3>Secret handling</h3><p>Provider credentials are environment-backed or encrypted at rest where stored. API serialization hides server tokens and domain transfer secrets.</p></div></div>
                        <div class="community-security-item"><span class="community-number">04</span><div><h3>Operational visibility</h3><p>Audit records, activity logs, structured module actions and secure response headers support review and incident follow-up.</p></div></div>
                    </div>
                </div>
            </section>

            <section class="community-section community-install" id="install">
                <div class="community-container">
                    <div class="community-section-heading install-heading"><div><p class="community-kicker">Start locally</p><h2>Bring your own infrastructure.</h2></div><p>Use the release candidate as a clean starting point. Provider write operations and production cutover are intentionally outside this local preparation.</p></div>
                    <div class="community-install-grid">
                        <div class="community-install-card community-requirements"><div class="community-card-top"><span class="community-card-index">01</span><span class="community-card-label">Requirements</span></div><h3>Known prerequisites</h3><ul><li><b>PHP 8.3+</b> with required Laravel extensions</li><li><b>Node.js 20+</b> and npm for frontend assets</li><li><b>MySQL / MariaDB</b> or another supported Laravel database</li><li>Queue worker, scheduler and a web server for deployment</li></ul></div>
                        <div class="community-install-card community-command-card"><div class="community-card-top"><span class="community-card-index">02</span><span class="community-card-label">Installation flow</span></div><h3>Clone, configure, migrate.</h3><div class="community-terminal"><div><i></i><i></i><i></i><span>community-edition</span></div><code><span>$</span> composer install<br><span>$</span> cp .env.example .env<br><span>$</span> php artisan key:generate<br><span>$</span> php artisan migrate<br><span>$</span> npm install && npm run build</code></div><p>Read the included installation notes before connecting real providers or customer data.</p></div>
                        <div class="community-install-card community-links-card"><div class="community-card-top"><span class="community-card-index">03</span><span class="community-card-label">Project links</span></div><h3>Follow the source trail.</h3><a href="https://hostingpodium.com/showcase/podium-panel/" target="_blank" rel="noreferrer"><span class="community-link-icon">↗</span><span><b>Podium Panel case study</b><small>hostingpodium.com/showcase/podium-panel</small></span></a><a href="https://hostingpodium.com/" target="_blank" rel="noreferrer"><span class="community-link-icon cyan">⌁</span><span><b>HostingPodium</b><small>hostingpodium.com</small></span></a><a href="mailto:support@hostingpodium.com"><span class="community-link-icon blue">@</span><span><b>Community support</b><small>support@hostingpodium.com</small></span></a></div>
                    </div>
                </div>
            </section>

            <section class="community-section community-release" id="release">
                <div class="community-container community-release-layout">
                    <div><p class="community-kicker community-kicker-cyan">Release candidate</p><h2>Free to inspect. Ready to qualify.</h2><p>The local candidate contains sanitized source, required assets, migrations, example configuration, tests and installation documentation. It does not include customer data, production credentials, historical backups or private audit notes, and it does not claim full WHMCS feature parity.</p><a class="community-button community-button-light" href="mailto:support@hostingpodium.com?subject=PodiumPanel%20Community%20Edition">Ask a release question <span aria-hidden="true">→</span></a></div>
                    <div class="community-release-aside"><div class="community-release-badge"><span>APACHE</span><strong>2.0</strong><small>Open-source license</small></div><div class="community-release-note"><span class="community-check" aria-hidden="true">✓</span><p><b>Local preparation status</b><br>Source and interface prepared for review. External provider staging remains a deployment responsibility.</p></div></div>
                </div>
            </section>
        </main>

        <footer class="community-footer">
            <div class="community-container community-footer-grid"><div><a class="community-brand footer-brand" href="https://hostingpodium.com/" target="_blank" rel="noreferrer"><img src="{{ asset('storage/logos/vW0vfoy9A328k7UOxhuE46pgzd8AOgqQrjIdJW7N.png') }}" alt="HostingPodium" width="140" height="76"><span class="community-brand-product">PodiumPanel<br><small>Community Edition</small></span></a><p>Hosting operations, made inspectable.</p></div><div class="community-footer-links"><span>Explore</span><a href="https://hostingpodium.com/" target="_blank" rel="noreferrer">HostingPodium</a><a href="https://ai.hostingpodium.com" target="_blank" rel="noreferrer">HostingPodium AI</a><a href="https://hostingpodium.com/showcase/airfms/" target="_blank" rel="noreferrer">AIRFMS</a></div><div class="community-footer-links"><span>Project</span><a href="#security">Security architecture</a><a href="#install">Installation requirements</a><a href="mailto:support@hostingpodium.com">support@hostingpodium.com</a></div></div>
            <div class="community-container community-footer-bottom"><span>© {{ date('Y') }} HostingPodium. PodiumPanel Community Edition.</span><span>Licensed under the Apache License, Version 2.0.</span></div>
        </footer>
    </body>
</html>
