<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Settings the super admin can change from the admin panel.
 *
 * Order of priority:   value saved in the database   ->   value from .env   ->   default in config/wantrix.php
 * The saved values are copied over the config at boot, so the rest of the app keeps using config('wantrix....') as before.
 * Secrets (Razorpay secret keys) are stored ENCRYPTED with APP_KEY and are never shown again in the browser.
 */
class PlatformSettings
{
    /** setting key => [config path, type, is secret] */
    public const FIELDS = [
        'agents.payout_mode' => ['wantrix.agents.payout_mode', 'string', false],
        'agents.payout_day' => ['wantrix.agents.payout_day', 'int', false],
        'agents.hold_days' => ['wantrix.agents.hold_days', 'int', false],
        'agents.self_signup' => ['wantrix.agents.self_signup', 'bool', false],
        'agents.require_approval' => ['wantrix.agents.require_approval', 'bool', false],
        'vendor_referral.enabled' => ['wantrix.vendor_referral.enabled', 'bool', false],
        'vendor_referral.percent' => ['wantrix.vendor_referral.percent', 'float', false],
        'vendor_referral.rule' => ['wantrix.vendor_referral.rule', 'string', false],
        'vendor_referral.hold_days' => ['wantrix.vendor_referral.hold_days', 'int', false],
        'razorpay.key_id' => ['wantrix.razorpay.key_id', 'string', false],
        'razorpay.key_secret' => ['wantrix.razorpay.key_secret', 'string', true],
        'razorpay.webhook_secret' => ['wantrix.razorpay.webhook_secret', 'string', true],
    ];

    public const CACHE_KEY = 'wantrix.settings';

    protected static array $envDefaults = [];
    protected static array $fromDatabase = [];

    /** Called once at boot (AppServiceProvider). */
    public static function applyToConfig(): void
    {
        foreach (self::FIELDS as $key => [$path]) {
            if (! array_key_exists($key, self::$envDefaults)) {
                self::$envDefaults[$key] = config($path);      // remember what .env gave us
            }
        }
        self::$fromDatabase = [];

        $stored = Cache::remember(self::CACHE_KEY, 600, fn () => Setting::pluck('value', 'key')->all());

        foreach ($stored as $key => $raw) {
            if (! isset(self::FIELDS[$key]) || $raw === null || $raw === '') {
                continue;
            }
            [$path, $type, $secret] = self::FIELDS[$key];
            try {
                $value = $secret ? Crypt::decryptString($raw) : $raw;
            } catch (\Throwable) {
                continue;                                       // APP_KEY changed: ignore the saved value, fall back to .env
            }
            config([$path => self::cast($value, $type)]);
            self::$fromDatabase[$key] = true;
        }
    }

    /** Where does the value in use come from? database | env | none */
    public static function source(string $key): string
    {
        if (isset(self::$fromDatabase[$key])) {
            return 'database';
        }
        return filled(self::$envDefaults[$key] ?? null) ? 'env' : 'none';
    }

    /** @param array<string, string> $values key => new value */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! isset(self::FIELDS[$key])) {
                continue;
            }
            $secret = self::FIELDS[$key][2];
            Setting::updateOrCreate(['key' => $key], ['value' => $secret ? Crypt::encryptString((string) $value) : (string) $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    /** Remove saved values, so the .env values are used again. */
    public static function forget(array $keys): void
    {
        Setting::whereIn('key', $keys)->delete();
        Cache::forget(self::CACHE_KEY);
    }

    protected static function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'float' => (float) $value,
            'int' => (int) $value,
            'bool' => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            default => $value,
        };
    }
}