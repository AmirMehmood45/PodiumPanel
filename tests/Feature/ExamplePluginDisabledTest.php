<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExamplePluginDisabledTest extends TestCase
{
    public function test_example_plugin_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('exampleplugin.index'));
        $this->assertFalse(Route::has('api.exampleplugin.index'));

        $this->get('/exampleplugins')->assertNotFound();
        $this->get('/api/v1/exampleplugins')->assertNotFound();
    }
}
