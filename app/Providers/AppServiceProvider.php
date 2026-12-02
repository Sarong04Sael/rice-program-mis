<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $appUrl = (string) config('app.url');

        if ($appUrl !== '') {
            URL::forceRootUrl(rtrim($appUrl, '/'));

            $scheme = parse_url($appUrl, PHP_URL_SCHEME);

            if (is_string($scheme) && $scheme !== '') {
                URL::forceScheme($scheme);
            }
        }

        // Government deployment / defense: enforce a real password policy on
        // every password that goes through Rules\Password::defaults()
        // (password reset, account creation, etc.). Deliberately no
        // ->uncompromised() so validation never depends on an external API —
        // LGU networks are frequently offline.
        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->numbers();
        });

        // The unread-notification badge is rendered on every authenticated
        // page (topbar + sidebar). Cache it so a page load does not fire two
        // COUNT queries against farmer_notifications.
        View::composer(['layouts.topbar', 'layouts.sidebar'], function ($view) {
            $userId = Auth::id();

            $view->with('unreadNotifications', $userId
                ? cache()->remember(
                    "user:unread:{$userId}",
                    60,
                    fn () => Auth::user()?->unreadNotificationsCount() ?? 0
                )
                : 0);
        });
    }
}
