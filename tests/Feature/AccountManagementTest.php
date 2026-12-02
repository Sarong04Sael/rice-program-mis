<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_provision_new_account(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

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
        $this->assertNull(
            User::where('email', 'field.officer@da.gov.ph')->first()->email_verified_at
        );
        Notification::assertSentTo(
            User::where('email', 'field.officer@da.gov.ph')->first(),
            VerifyEmail::class
        );
    }

    public function test_administrator_cannot_change_account_email_without_current_password(): void
    {
        $admin = User::factory()->admin()->create();
        $account = User::factory()->create(['email' => 'officer@da.gov.ph']);

        $response = $this->actingAs($admin)->put("/accounts/{$account->id}", [
            'name' => 'Field Officer',
            'email' => 'new.officer@da.gov.ph',
            'role' => 'staff',
            'agency_id' => $account->agency_id,
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'email' => 'officer@da.gov.ph',
        ]);
    }

    public function test_administrator_can_change_account_email_with_current_password_and_it_stays_unverified(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $account = User::factory()->create(['email' => 'officer@da.gov.ph']);

        $response = $this->actingAs($admin)->put("/accounts/{$account->id}", [
            'name' => 'Field Officer',
            'email' => 'new.officer@da.gov.ph',
            'password' => null,
            'password_confirmation' => null,
            'role' => 'staff',
            'agency_id' => $account->agency_id,
            'current_password' => 'password',
        ]);

        $response->assertRedirect(route('accounts.index'));
        $account->refresh();
        $this->assertSame('new.officer@da.gov.ph', $account->email);
        $this->assertNull($account->email_verified_at);
        Notification::assertSentTo($account, VerifyEmail::class);
    }

    public function test_administrator_cannot_provision_duplicate_email(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/accounts', [
            'name' => 'Field Officer',
            'email' => $admin->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'staff',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'field.officer@da.gov.ph']);
    }

    public function test_staff_cannot_update_accounts(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $response = $this->actingAs($staff)->put('/accounts/1', [
            'name' => 'Field Officer',
            'email' => 'field.officer@da.gov.ph',
            'role' => 'staff',
        ]);

        $response->assertForbidden();
    }
}