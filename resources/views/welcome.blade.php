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
                    <a href="#capabilities">Capabilities</a><a href="#security">Security</a><a href="#install">Install</a><a href="#release">Release</a>
                </nav>
                <a class="community-nav-cta" href="#install">Get started <span aria-hidden="true">↗</span></a>
                <details class="community-mobile-menu">
                    <summary aria-label="Open navigation"><span></span><span></span><span></span></summary>
                    <nav class="community-nav" aria-label="Mobile navigation">
                        <a href="#capabilities">Capabilities</a><a href="#security">Security</a><a href="#install">Install</a><a href="#release">Release</a>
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
                        <h1>Open-source hosting business <span>management.</span></h1>
                        <p class="community-hero-lede">PodiumPanel Community Edition brings services, domains, billing, support and operational controls into one Laravel application you can inspect, extend and run on your own infrastructure.</p>
                        <div class="community-hero-actions"><a class="community-button community-button-primary" href="#install">Explore installation <span aria-hidden="true">→</span></a><a class="community-button community-button-quiet" href="https://hostingpodium.com/showcase/podium-panel/" target="_blank" rel="noreferrer">Read the case study <span aria-hidden="true">↗</span></a></div>
                        <div class="community-hero-meta" aria-label="Project metadata"><span><strong>PHP 8.3+</strong> runtime</span><span><strong>Laravel</strong> application core</span><span><strong>Apache-2.0</strong> licensed</span></div>
                    </div>
                    <div class="community-product-shot" aria-label="Representative PodiumPanel client dashboard preview">
                        <div class="community-shot-glow" aria-hidden="true"></div>
                        <div class="community-shot-window">
                            <div class="community-shot-topbar"><div class="community-shot-brand"><span class="community-shot-mark">P</span><span>PodiumPanel</span></div><span class="community-shot-status"><i aria-hidden="true"></i> System ready</span><span class="community-shot-user" aria-hidden="true">AM</span></div>
                            <div class="community-shot-layout">
                                <aside class="community-shot-sidebar" aria-hidden="true"><span class="community-shot-side-label">WORKSPACE</span><span class="community-shot-side-item active"><b>⌂</b> Overview</span><span class="community-shot-side-item"><b>▦</b> Services</span><span class="community-shot-side-item"><b>◎</b> Domains</span><span class="community-shot-side-item"><b>□</b> Invoices</span><span class="community-shot-side-item"><b>?</b> Support</span><span class="community-shot-side-label shot-side-bottom">ADMIN</span><span class="community-shot-side-item"><b>⚙</b> Settings</span></aside>
                                <div class="community-shot-content">
                                    <div class="community-shot-heading"><div><small>CLIENT AREA / OVERVIEW</small><h2>Good morning, operator</h2></div><span class="community-shot-date">Today · Local workspace</span></div>
                                    <div class="community-shot-cards"><div><small>ACTIVE SERVICES</small><strong>—</strong><em>Live account view</em></div><div><small>DOMAINS</small><strong>—</strong><em>Managed in one place</em></div><div><small>OPEN TICKETS</small><strong>—</strong><em>Support queue</em></div></div>
                                    <div class="community-shot-panels"><div class="community-shot-panel community-shot-chart"><div class="community-shot-panel-title"><b>Service activity</b><span>Last 30 days</span></div><div class="community-bars" aria-hidden="true"><i style="height:34%"></i><i style="height:48%"></i><i style="height:42%"></i><i style="height:64%"></i><i style="height:58%"></i><i style="height:76%"></i><i style="height:69%"></i><i style="height:88%"></i><i style="height:78%"></i><i style="height:94%"></i></div></div><div class="community-shot-panel"><div class="community-shot-panel-title"><b>Workspace links</b><span>Quick access</span></div><p><span class="community-shot-mini-icon">↗</span> Manage services</p><p><span class="community-shot-mini-icon cyan">⌁</span> Review invoices</p><p><span class="community-shot-mini-icon blue">?</span> Contact support</p></div></div>
                                </div>
                            </div>
                        </div>
                        <p class="community-shot-caption"><span aria-hidden="true">●</span> Representative authenticated dashboard view · no production data</p>
                    </div>
                </div>
            </section>

            <section class="community-trust-strip" aria-label="Project highlights"><div class="community-container community-trust-grid"><span>Built by <a href="https://hostingpodium.com/" target="_blank" rel="noreferrer">HostingPodium</a></span><span class="community-trust-separator" aria-hidden="true"></span><span>Designed for inspectable operations</span><span class="community-trust-separator" aria-hidden="true"></span><span>Licensed under Apache License 2.0</span></div></section>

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
                    <div><p class="community-kicker community-kicker-cyan">Release candidate</p><h2>Free to inspect. Ready to qualify.</h2><p>The local candidate contains sanitized source, required assets, migrations, example configuration, tests and installation documentation. It does not include customer data, production credentials, historical backups or private audit notes.</p><a class="community-button community-button-light" href="mailto:support@hostingpodium.com?subject=PodiumPanel%20Community%20Edition">Ask a release question <span aria-hidden="true">→</span></a></div>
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
