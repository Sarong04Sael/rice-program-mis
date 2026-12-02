<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_unverified_users_are_redirected_to_the_verification_prompt(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_login_throttles_after_repeated_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_login_with_an_email_not_registered_in_the_database_fails(): void
    {
        $response = $this->post('/login', [
            'email' => 'ghost@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_screen_renders_a_csrf_token_that_matches_the_current_session(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);

        $token = $this->extractCsrfTokenFromResponse($response);

        $this->assertNotEmpty($token);
        $this->assertSame($this->app['session']->token(), $token);
    }

    public function test_login_screen_keeps_the_same_csrf_token_across_tabs_and_refreshes(): void
    {
        $first = $this->get('/login');
        $firstToken = $this->extractCsrfTokenFromResponse($first);
        $this->assertNotEmpty($firstToken);

        $second = $this->get('/login');
        $secondToken = $this->extractCsrfTokenFromResponse($second);
        $this->assertNotEmpty($secondToken);

        // Rendering the login page must not rotate the token: another tab or a
        // refreshed form would otherwise be left holding a stale token.
        $this->assertSame($firstToken, $secondToken);
        $this->assertSame($this->app['session']->token(), $secondToken);

        $response = $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
            '_token' => $firstToken,
        ]);

        // The first tab's token is still valid for this session.
        $response->assertSessionHasErrors('email');
    }

    public function test_successful_login_rotates_the_csrf_token_so_a_previously_issued_token_becomes_stale(): void
    {
        $user = User::factory()->create();

        $response = $this->get('/login');
        $token = $this->extractCsrfTokenFromResponse($response);
        $this->assertNotEmpty($token);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            '_token' => $token,
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        // A successful login regenerates the session, rotating the CSRF token.
        // Any login form that was rendered before the regeneration (for example
        // through browser Back navigation) now holds a stale token and must no
        // longer be accepted.
        $this->assertNotSame($token, $this->app['session']->token());
    }

    public function test_verified_user_can_log_in_again_after_logout_without_requiring_verification_again(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        // Sign in once, then sign out � the email must stay verified.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();

        // Sign back in. A verified user must land on the dashboard directly and
        // must not be sent through the email verification prompt again.
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        // Logging in (or out) must never trigger a verification email.
        Notification::assertNothingSent();
    }

    public function test_logout_does_not_clear_the_users_email_verification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->post('/logout');

        $this->assertGuest();

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_back_after_logout_cannot_reach_protected_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout');
        $this->assertGuest();

        // Browser "Back" must make the server check auth again instead of
        // showing a cached snapshot of the dashboard.
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_and_protected_pages_are_not_browser_cacheable(): void
    {
        $login = $this->get('/login');
        $this->assertStringContainsString('no-store', (string) $login->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $login->headers->get('Cache-Control'));

        $user = User::factory()->create();
        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboard->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $dashboard->headers->get('Cache-Control'));
    }

    public function test_stale_login_form_recovers_through_the_login_screen(): void
    {
        Route::middleware('web')->post('/__test/token-mismatch', function () {
            throw new TokenMismatchException();
        });

        $response = $this->post('/__test/token-mismatch');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    public function test_user_can_log_in_with_remember_me(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        // A remember-me login must queue a remember cookie for the user.
        $response->assertPlainCookie($this->rememberCookieName());

        // The remember cookie must outlive a normal browser session so the
        // user is still signed in after closing and reopening the browser.
        $rememberCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === $this->rememberCookieName());

        $this->assertNotNull($rememberCookie);
        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $rememberCookie->getExpiresTime());
    }

    public function test_user_can_log_in_without_remember_me(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => false,
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        // Without the remember-me checkbox no remember cookie may be queued.
        $response->assertCookieMissing($this->rememberCookieName());
    }

    public function test_session_expiration_redirects_anonymous_users_to_the_login_screen(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Please sign in to continue.');
    }

    private function rememberCookieName(): string
    {
        return 'remember_web_'.sha1(\Illuminate\Auth\SessionGuard::class);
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
