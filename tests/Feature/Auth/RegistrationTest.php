<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Self-registration is intentionally disabled (hardened for government use).
 * Accounts are provisioned by an admin. These assertions lock that decision
 * in: the routes must remain absent.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_screen_is_not_available(): void
    {
        $response = $this->get('/register');

        $response->assertNotFound();
    }

    public function test_self_registration_is_rejected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Strong-pass1',
            'password_confirmation' => 'Strong-pass1',
        ]);

        $response->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com',
        ]);
    }

    public function test_administrator_can_provision_new_account(): void
    {
        $admin = \App\Models\User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/accounts', [
            'name' => 'Field Officer',
            'email' => 'field.officer@da.gov.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'staff',
        ]);

        $response->assertRedirect(route('accounts.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'field.officer@da.gov.ph',
            'role' => 'staff',
        ]);
    }

    public function test_staff_cannot_access_or_provision_accounts(): void
    {
        $staff = \App\Models\User::factory()->create(['role' => 'staff']);

        $response = $this->actingAs($staff)->post('/accounts', [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@da.gov.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'staff',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized@da.gov.ph',
        ]);
    }

    public function test_provisioned_account_starts_unverified_and_receives_a_verification_email(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/accounts', [
            'name' => 'Field Officer',
            'email' => 'new.officer@da.gov.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'staff',
        ])->assertRedirect(route('accounts.index'));

        $user = User::where('email', 'new.officer@da.gov.ph')->firstOrFail();

        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
