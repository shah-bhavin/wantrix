<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\Vendor;
use App\Support\VendorContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class ApiKeyAuth
{
    /** $mode "mcp" lets POST through for read-only keys (the MCP tools check read/write themselves). */
    public function handle(Request $request, Closure $next, string $mode = 'rest')
    {
        $raw = $request->bearerToken() ?: $request->header('X-API-Key');
        $key = $raw ? VendorContext::withoutVendor(fn () => ApiKey::where('key_hash', hash('sha256', $raw))->first()) : null;

        if (! $key || ($key->expires_at && $key->expires_at->isPast())) {
            return response()->json(['error' => 'Invalid or expired API key.'], 401);
        }
        if ($key->allowed_ips && ! IpUtils::checkIp((string) $request->ip(), $key->allowed_ips)) {
            return response()->json(['error' => 'IP address not allowed for this key.'], 403);
        }
        if ($mode === 'rest' && ! $key->canWrite() && ! $request->isMethodSafe()) {
            return response()->json(['error' => 'This key is read-only.'], 403);
        }
        $vendor = Vendor::find($key->vendor_id);
        if (! $vendor || ! $vendor->hasAccess()) {
            return response()->json(['error' => 'Subscription is not active.'], 402);
        }

        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        VendorContext::set($key->vendor_id);
        $request->attributes->set('api_key', $key);
        return $next($request);
    }

    public function terminate($request, $response): void
    {
        VendorContext::set(null);
    }
}
