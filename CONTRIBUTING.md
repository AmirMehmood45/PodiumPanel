# Contributing to PodiumPanel Community Edition

Thank you for helping improve PodiumPanel.

## Before opening a change

- Check existing issues and pull requests.
- Keep changes focused and explain the user or operator problem they solve.
- Do not include credentials, customer records, SQL dumps, backups, private audit material or generated runtime files.
- Do not claim provider validation, benchmarks or security certifications without reproducible evidence.

## Local verification

    composer install
    npm ci
    /usr/bin/php8.3 artisan test
    npm run build
    composer audit
    npm audit --omit=dev

Use a disposable database. Provider integrations must be exercised only with non-production sandbox accounts.

## Pull requests

Describe the change, test commands, migration impact, security considerations and any provider-specific limitations. Include screenshots for user-interface changes. Keep the Apache License and third-party notices intact.
