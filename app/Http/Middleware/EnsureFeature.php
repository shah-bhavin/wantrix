<?php

namespace App\Http\Middleware;

use App\Enums\Feature;
use Closure;
use Illuminate\Http\Request;

/** feature:campaigns -> only plans that include Broadcast campaigns may open this page. */
class EnsureFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $f = Feature::from($feature);
        if (! $request->user()->vendor->canUse($f)) {
            return redirect('/billing')->with('error', "Your plan does not include {$f->label()}. Upgrade to use it.");
        }
        return $next($request);
    }
}
