<?php

namespace Tests\Feature;

use App\Services\ModuleContractService;
use Tests\TestCase;

class ModuleContractTest extends TestCase
{
    public function test_example_plugin_manifest_satisfies_module_contract(): void
    {
        $service = app(ModuleContractService::class);
        $manifest = $service->manifest('ExamplePlugin');

        $this->assertSame([], $service->validate($manifest));
        $this->assertSame('ExamplePlugin', $manifest['name']);
        $this->assertSame('example-plugin', $manifest['alias']);
        $this->assertSame('1.0.0', $manifest['version']);
        $this->assertContains('admin.web', $manifest['contract']['extension_points']);
        $this->assertContains('webhooks.events', $manifest['contract']['extension_points']);
    }

    public function test_example_plugin_routes_are_explicit_permission_gated_and_read_only(): void
    {
        $webRoutes = file_get_contents(base_path('Modules/ExamplePlugin/routes/web.php'));
        $apiRoutes = file_get_contents(base_path('Modules/ExamplePlugin/routes/api.php'));
        $controller = file_get_contents(base_path('Modules/ExamplePlugin/app/Http/Controllers/ExamplePluginController.php'));

        $this->assertStringContainsString("'can:manage settings'", $webRoutes);
        $this->assertStringContainsString("prefix('admin/modules/example-plugin')", $webRoutes);
        $this->assertStringContainsString('Route::get(', $webRoutes);
        $this->assertStringNotContainsString('Route::resource', $webRoutes);
        $this->assertStringNotContainsString('Route::post(', $webRoutes);

        $this->assertStringContainsString("'auth:sanctum'", $apiRoutes);
        $this->assertStringContainsString("'can:manage settings'", $apiRoutes);
        $this->assertStringContainsString("prefix('v1/admin/modules/example-plugin')", $apiRoutes);
        $this->assertStringNotContainsString('apiResource', $apiRoutes);
        $this->assertStringNotContainsString('Route::post(', $apiRoutes);

        $this->assertStringNotContainsString('function store', $controller);
        $this->assertStringNotContainsString('function update', $controller);
        $this->assertStringNotContainsString('function destroy', $controller);
    }

    public function test_module_contract_documentation_exists(): void
    {
        $documentation = file_get_contents(base_path('docs/MODULE_CONTRACT.md'));

        $this->assertStringContainsString('admin/modules/{alias}', $documentation);
        $this->assertStringContainsString('api/v1/admin/modules/{alias}', $documentation);
        $this->assertStringContainsString('install', $documentation);
        $this->assertStringContainsString('enable', $documentation);
        $this->assertStringContainsString('disable', $documentation);
        $this->assertStringContainsString('upgrade', $documentation);
        $this->assertStringContainsString('uninstall', $documentation);
    }
}
