<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->append(\App\Http\Middleware\LogUserActivity::class);

        // Sensitive pages must never be restored from the browser cache or
        // the back/forward cache with a stale CSRF token or protected content.
        $middleware->web(append: [
            \App\Http\Middleware\PreventResponseCaching::class,
        ]);
    })
        
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A stale login form (browser Back) or an expired session must recover
        // through the login screen instead of showing a bare 419 page.
        // Laravel converts TokenMismatchException into an HttpException(419)
        // before render callbacks run, so match on the status code here.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session has expired. Please refresh the page and try again.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('status', 'Your session expired or the page was inactive. Please sign in again.');
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()
                ->guest(route('login'))
                ->with('status', 'Please sign in to continue.');
        });
    })->create();