# Project Overview: PodiumPanel
PodiumPanel is a high-performance web hosting and client management panel built on the Laravel framework, designed as a modern, secure alternative to WHMCS.

## Architectural Rules
- Core framework: Laravel (PHP). Follow standard Laravel design patterns (Models, Controllers, Blade/Inertia, Migrations).
- Database layer: Eloquent ORM. Focus on clean data relations and transactional security.
- Scope: Standard single-tenant application architecture optimized for bare-metal or cloud hosting environments.

## Analysis Goal
Analyze this Laravel codebase against standard web hosting management software (WHMCS).
1. Identify existing modules (e.g., Client Management, Billing/Invoicing, Support, Automation/Provisioning) and assess their current state.
2. Highlight missing features, security enhancements, or automation loops needed to make it a fully-featured WHMCS competitor.
