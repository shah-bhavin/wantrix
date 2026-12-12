<?php

namespace App\Http\Middleware;

use App\Enums\VendorRole;
use Closure;
use Illuminate\Http\Request;

/** Viewers can look but not change anything. */
class BlockViewerWrites
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role === VendorRole::Viewer && ! $request->isMethodSafe()) {
            abort(403, 'Viewers have read-only access.');
        }
        return $next($request);
    }
}
