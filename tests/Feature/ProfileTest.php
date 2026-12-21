<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_page_modals_and_feedback_use_compiled_hooks(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->withSession(['status' => 'profile-updated'])
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('data-modal-open="#confirm-user-deletion"', false)
            ->assertSee('id="confirm-user-deletion"', false)
            ->assertSee('data-modal', false)
            ->assertSee('data-modal-close', false)
            ->assertSee('data-auto-dismiss="2000"', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('x-show=', false)
            ->assertDontSee('x-on:', false)
            ->assertDontSee('@click=', false);

        foreach (['password-updated', 'notifications-updated'] as $status) {
            $this
                ->actingAs($user)
                ->withSession(['status' => $status])
                ->get('/profile')
                ->assertOk()
                ->assertSee('data-auto-dismiss="2000"', false)
                ->assertDontSee('x-data=', false)
                ->assertDontSee('x-show=', false);
        }
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_registrar_contact_profile_fields_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'phone' => '+1.5551234567',
                'company' => 'Client Hosting LLC',
                'country' => 'US',
                'address1' => '742 Evergreen Terrace',
                'address2' => 'Suite 200',
                'city' => 'Springfield',
                'state' => 'IL',
                'postal_code' => '62704',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('+1.5551234567', $user->phone);
        $this->assertSame('Client Hosting LLC', $user->company);
        $this->assertSame('US', $user->country);
        $this->assertSame('742 Evergreen Terrace', $user->address1);
        $this->assertSame('Suite 200', $user->address2);
        $this->assertSame('Springfield', $user->city);
        $this->assertSame('IL', $user->state);
        $this->assertSame('62704', $user->postal_code);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
