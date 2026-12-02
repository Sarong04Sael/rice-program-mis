<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post('/email/verification-notification');

        $response->assertRedirect();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_link_is_expired(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(-1),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertStatus(403);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_users_cannot_request_another_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/email/verification-notification');

        $response->assertRedirect();
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_verification_link_uses_configured_lan_application_url(): void
    {
        config(['app.url' => 'http://192.168.1.12/rice-program-mis/public']);
        URL::forceRootUrl('http://192.168.1.12/rice-program-mis/public');

        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->assertStringStartsWith('http://192.168.1.12/rice-program-mis/public/verify-email/', $verificationUrl);
        $this->assertStringNotContainsString('localhost', $verificationUrl);
        $this->assertStringNotContainsString('127.0.0.1', $verificationUrl);
        $this->assertStringContainsString('expires=', $verificationUrl);
        $this->assertStringContainsString('signature=', $verificationUrl);
    }

    public function test_guest_redirected_from_email_verification_link_can_login_and_complete_verification(): void
    {
        Event::fake();

        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // An unauthenticated visitor who clicks the emailed verification link is
        // bounced to the login screen by the auth middleware.
        $response = $this->get($verificationUrl);
        $response->assertRedirect('/login');

        // The login screen must hand out a CSRF token that is valid for the
        // current session before the credentials are submitted.
        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);

        $token = $this->extractCsrfTokenFromResponse($loginResponse);
        $this->assertNotEmpty($token);

        // Logging in with that token authenticates the visitor.
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            '_token' => $token,
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();

        // The signed verification link can now be consumed for that session.
        $response = $this->get($verificationUrl);
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_user_logging_in_again_is_not_redirected_to_the_verification_notice(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();

        // A verified user must pass straight through to the dashboard and must
        // not be shown (or asked to use) the email verification prompt again.
        $this->get('/dashboard')->assertOk();
        $this->get('/verify-email')->assertRedirect(route('dashboard', absolute: false));

        Notification::assertNothingSent();
    }

    private function extractCsrfTokenFromResponse($response): string
    {
        $content = $response->getContent();

        if (! preg_match('/name="_token" value="([^"]+)"/', (string) $content, $matches)) {
            return '';
        }

        return $matches[1];
    }
}
