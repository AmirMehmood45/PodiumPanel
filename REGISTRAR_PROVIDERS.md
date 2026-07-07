# Registrar Provider Contract

The production registrar surface is intentionally registry-backed.

Implemented providers:

- `namecheap`: automated Namecheap provider for availability, registration, renewal, transfer, DNS, nameserver, contact, privacy, and lock operations.
- `manual`: fail-closed provider for externally managed registrar accounts. It can be selected as a known provider key, but it does not perform automated writes or mutate domains as registrar-confirmed.

To add another registrar:

1. Implement `App\Contracts\RegistrarProvider`.
2. Register the provider in `config/registrars.php` with a unique lowercase key, driver name, service class, sandbox support flag, and supported write operations.
3. Extend `deploy:validate-staging-providers` or add provider-specific staging checks so credentials are verified without write mutations.
4. Add feature tests for fail-closed missing credentials, successful sandbox-style writes, status polling, and local state preservation on provider failure.

Unsupported registrar keys must fail closed. They must not silently reuse the Namecheap implementation or dummy-success paths outside local/testing.
