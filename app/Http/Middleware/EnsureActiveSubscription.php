<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** A business whose plan ended (or that was suspended) can only see the Billing page. */
class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next)
    {
        $vendor = $request->user()?->vendor;

        if ($vendor?->is_suspended) {
            abort(403, 'This business account has been suspended. Please contact support.');
        }
        if (! $vendor || ! $vendor->hasAccess()) {
            return redirect('/billing')->with('error', 'Your plan has ended. Choose a plan to continue.');
        }
        return $next($request);
    }
}
