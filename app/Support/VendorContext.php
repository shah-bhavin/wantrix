<?php

namespace App\Support;

/**
 * "Which business are we working for right now?"
 * Web pages use the logged-in user's business. Queue jobs and webhooks set it by hand with run().
 */
class VendorContext
{
    protected static ?int $id = null;
    protected static bool $bypass = false;

    public static function set(?int $id): void
    {
        static::$id = $id;
    }

    public static function id(): ?int
    {
        return static::$id ?? auth()->user()?->vendor_id;
    }

    public static function bypassed(): bool
    {
        return static::$bypass;
    }

    /** Run some code "as" a business, then go back to what it was before. */
    public static function run(int $vendorId, callable $fn): mixed
    {
        $previous = static::$id;
        static::$id = $vendorId;
        try {
            return $fn();
        } finally {
            static::$id = $previous;
        }
    }

    /** Run some code that must see ALL businesses (e.g. finding a number by its webhook key). Use sparingly. */
    public static function withoutVendor(callable $fn): mixed
    {
        $previous = static::$bypass;
        static::$bypass = true;
        try {
            return $fn();
        } finally {
            static::$bypass = $previous;
        }
    }
}
