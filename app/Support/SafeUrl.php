<?php

namespace App\Support;

use InvalidArgumentException;

/** SSRF guard for user-supplied webhook / automation URLs. */
class SafeUrl
{
    public static function assertPublic(string $url): void
    {
        $p = parse_url($url);
        if (! $p || ! in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) {
            throw new InvalidArgumentException('URL must be http(s).');
        }
        $host = $p['host'];
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $ips) throw new InvalidArgumentException('Host does not resolve.');
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('URL points to a private or reserved address.');
            }
        }
    }
}
