<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Single-page forms. The page sends every normal form with JavaScript and the header "X-Wx-Form".
 * A form normally answers "go to this address" (a redirect). For those requests we answer with that
 * address as JSON, and the page opens it without reloading. The flash message and the form errors are
 * already stored in the session, so the next page shows them as usual.
 * Without the header (a normal browser submit) nothing changes at all.
 */
class SpaFormRedirects
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->headers->has('X-Wx-Form') && $response instanceof RedirectResponse) {
            return response()->json(['redirect' => $response->getTargetUrl()]);
        }
        return $response;
    }
}
