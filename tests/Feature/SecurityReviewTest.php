<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_hardened_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeaderMissing('Server');

        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertIsString($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $csp);
    }

    public function test_csrf_exemption_is_limited_to_verified_gateway_ingress_routes(): void
    {
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

        $this->assertIsString($bootstrap);
        $this->assertStringContainsString('preventRequestForgery', $bootstrap);
        $this->assertStringContainsString("'payment/invoices/*/*/callback'", $bootstrap);
        $this->assertStringContainsString("'payment/webhooks/*'", $bootstrap);
        $this->assertSame(1, substr_count($bootstrap, 'payment/invoices/*/*/callback'));
        $this->assertSame(1, substr_count($bootstrap, 'payment/webhooks/*'));
    }

    public function test_confirmed_two_factor_users_are_challenged_and_returned_to_intended_page(): void
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();
        $user = User::factory()->create([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => json_encode(['recovery-code']),
        ]);

        $target = route('client.invoices.index');

        $this->actingAs($user)
            ->get($target)
            ->assertRedirect(route('client.two-factor.challenge'))
            ->assertSessionHas('url.intended', $target);

        $this->post(route('client.two-factor.verify'), [
            'code' => $google2fa->getCurrentOtp($secret),
        ])
            ->assertRedirect($target)
            ->assertSessionHas('two_factor_authenticated', true);
    }

    public function test_api_user_response_does_not_expose_authentication_secrets(): void
    {
        $user = User::factory()->create([
            'password' => 'secret-password',
            'remember_token' => 'remember-token',
            'two_factor_secret' => 'totp-secret',
            'two_factor_recovery_codes' => json_encode(['recovery-code']),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('remember_token')
            ->assertJsonMissingPath('two_factor_secret')
            ->assertJsonMissingPath('two_factor_recovery_codes');
    }

    public function test_admin_api_requires_sanctum_authentication_and_staff_permissions(): void
    {
        $this->seed(InitialDataSeeder::class);

        $this->getJson('/api/admin/invoices')
            ->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/admin/invoices')
            ->assertForbidden();
    }
}
