<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Keeps each kind of user in their own area: type:super_admin, type:agent or type:vendor. */
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types)
    {
        $user = $request->user();
        if (! $user || $user->is_active === false) {
            auth()->logout();
            return redirect('/login')->withErrors(['email' => 'This account is switched off.']);
        }
        if (! in_array($user->type->value, $types, true)) {
            return redirect($user->type->home());      // wrong area: send them to their own home
        }
        return $next($request);
    }
}
