<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * A tiny job runs every minute and leaves a time stamp. If the stamp is old, the queue worker
 * (or the scheduler) is NOT running, and nothing in the background will happen.
 */
class QueueHealth
{
    public const KEY = 'wantrix:queue_heartbeat';

    public static function beat(): void
    {
        Cache::put(self::KEY, now()->timestamp, now()->addDay());
    }

    public static function isRunning(): bool
    {
        $last = Cache::get(self::KEY);
        return $last !== null && (now()->timestamp - (int) $last) < 300;
    }
}
