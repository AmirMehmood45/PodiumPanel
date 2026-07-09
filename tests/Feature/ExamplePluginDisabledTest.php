<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamplePluginDisabledTest extends TestCase
{
    use RefreshDatabase;
    public function test_example_plugin_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('exampleplugin.index'));
        $this->assertFalse(Route::has('api.exampleplugin.index'));
        $this->assertFalse(Route::has('admin.modules.example-plugin.index'));
        $this->assertFalse(Route::has('api.admin.modules.example-plugin.status'));

        $this->get('/exampleplugins')->assertNotFound();
        $this->get('/api/v1/exampleplugins')->assertNotFound();
        $this->get('/admin/modules/example-plugin')->assertNotFound();
        $this->get('/api/v1/admin/modules/example-plugin')->assertNotFound();
    }
}
