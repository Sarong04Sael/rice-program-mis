<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectToRouteController extends Controller
{
    /**
     * Redirect to a named route while keeping an absolute URL.
     *
     * The built-in Route::redirect() emits a root-relative Location header
     * that drops the application's base path (broken on subdirectory /
     * WAMP deployments, where the browser lands on the host root and the
     * server answers 404). Redirecting to a named route generates a full
     * absolute URL that preserves the base path.
     *
     * @param  string  $redirect_route - route default set on the route definition
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route(
            (string) $request->route()->parameter('redirect_route')
        );
    }
}