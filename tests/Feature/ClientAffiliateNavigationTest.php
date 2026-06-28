<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAffiliateNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_top_navigation_renders_affiliate_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->view('layouts.navigation')
            ->assertSee(route('client.affiliates.index'), false)
            ->assertSee('Affiliates');
    }
}
