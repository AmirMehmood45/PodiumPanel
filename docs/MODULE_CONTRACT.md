# Module Contract

AUD-031 defines the supported extension boundary for local and third-party modules. Modules are powered by `nwidart/laravel-modules`, but a module is not production-safe until its manifest, routes, permissions, migrations, and tests satisfy this contract.

## Manifest

Each module must define `module.json` with:

- `name`: StudlyCase module name.
- `alias`: lower-kebab-case operator-facing identifier.
- `description`: non-empty review summary.
- `version`: `MAJOR.MINOR.PATCH`.
- `providers`: explicit service provider classes.
- `files`: explicit autoloaded files, usually empty.
- `contract`: lifecycle, extension points, permissions, route prefixes, and security declarations.

The local validator is `App\Services\ModuleContractService`.

Marketplace packages must use contract status `marketplace-reviewed`. Example or local-only scaffolds can use `production-safe-example`, but that status is not installable through the marketplace flow.

## Marketplace Packaging

AUD-046 adds a reviewed local marketplace installer around the module contract. Operators place third-party-style packages in `storage/app/module-marketplace` or the configured `MODULE_MARKETPLACE_PACKAGES_PATH`.

Each package must include:

- A single ZIP archive with one root module directory.
- A root `module.json` that satisfies the module contract.
- A `.sha256` sidecar containing the archive SHA-256 checksum.
- A `.sig` sidecar containing `hash_hmac('sha256', checksum, MODULE_MARKETPLACE_SIGNING_KEY)`.

The installer rejects unsigned packages, checksum mismatches, path traversal entries, multiple module roots, existing destination modules, and contracts that are not `marketplace-reviewed`. Installed modules are written to `Modules/{Name}` and kept disabled in `modules_statuses.json` until an admin explicitly enables them.

Admin surface:

- `GET admin/module-marketplace`
- `POST admin/module-marketplace/install`
- `POST admin/module-marketplace/{module}/enable`
- `POST admin/module-marketplace/{module}/disable`

API surface:

- `GET api/v1/admin/module-marketplace`
- `POST api/v1/admin/module-marketplace/install`
- `POST api/v1/admin/module-marketplace/{module}/enable`
- `POST api/v1/admin/module-marketplace/{module}/disable`

## Lifecycle

Modules must document these lifecycle operations before enablement:

- `install`: migrations/config publishing and default permissions.
- `enable`: route/provider activation through `modules_statuses.json`.
- `disable`: route/provider deactivation without deleting tenant data.
- `upgrade`: forward-only migrations and compatibility notes.
- `uninstall`: manual, reviewed data-removal procedure.

Production modules must ship focused tests for install/enable/disable behavior before being enabled.

## Extension Points

Supported extension points are intentionally narrow:

- `admin.web`: authenticated admin pages.
- `admin.api`: versioned admin JSON endpoints.
- `settings.view`: settings/admin configuration surfaces.
- `navigation.admin`: admin navigation entries.
- `webhooks.events`: event listeners that publish through the outbound webhook system.

Unsupported extension points must fail contract validation until the application defines ownership, permissions, and tests for them.

## Route Rules

Web routes must live under `admin/modules/{alias}`, require `auth`, `verified`, and an explicit permission gate, and must not publish resourceful placeholder mutations.

API routes must live under `api/v1/admin/modules/{alias}`, require `auth:sanctum`, and require an explicit permission gate. API routes must return JSON and must not use client controllers.

## Security Rules

Modules must not use inline scripts, `javascript:` links, unscoped database writes, hidden background network calls, or unaudited payment/provisioning mutations. Any module that needs external calls, payment actions, provisioning, or registrar access needs a dedicated contract extension and focused tests before enablement.

## ExamplePlugin

`Modules/ExamplePlugin` is the reference scaffold. It remains disabled in `modules_statuses.json`, exposes only read-only example endpoints when enabled, and is covered by `tests/Feature/ModuleContractTest.php` plus `tests/Feature/ExamplePluginDisabledTest.php`.
