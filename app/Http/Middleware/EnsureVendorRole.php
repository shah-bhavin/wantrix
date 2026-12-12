<?php

namespace App\Http\Middleware;

use App\Enums\VendorRole;
use Closure;
use Illuminate\Http\Request;

/** role:admin means "admin or owner". Used inside a business. */
class EnsureVendorRole
{
    public function handle(Request $request, Closure $next, string $minimum = 'staff')
    {
        abort_unless($request->user()?->hasRole(VendorRole::from($minimum)), 403, 'You do not have permission for this.');
        return $next($request);
    }
}
