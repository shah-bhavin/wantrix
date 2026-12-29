<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Email (SMTP) settings that the super admin fills in the panel (Admin, Email).
 * They are applied over the .env values when the app starts. The password is stored encrypted.
 */
final class MailSettings
{
    public const CACHE = 'wantrix.mail';
    private const FIELDS = ['host', 'port', 'username', 'password', 'encryption', 'from_address', 'from_name'];

    /** @return array<string, string> saved values, the password already decrypted */
    public static function all(): array
    {
        $raw = Cache::remember(self::CACHE, 600, fn () => Setting::where('key', 'like', 'mail.%')->pluck('value', 'key')->all());
        $out = [];
        foreach (self::FIELDS as $field) {
            $value = $raw['mail.'.$field] ?? null;
            if ($value !== null && $field === 'password') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable) {
                    $value = null;                                  // APP_KEY changed: ignore it
                }
            }
            $out[$field] = (string) $value;
        }
        return $out;
    }

    /** Called when the app starts (AppServiceProvider). Nothing saved = the .env file is used as before. */
    public static function apply(): void
    {
        $s = self::all();
        if ($s['host'] === '') {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $s['encryption'] === 'ssl' ? 'smtps' : 'smtp',      // 465 = ssl (smtps), 587 = starttls (smtp)
            'mail.mailers.smtp.host' => $s['host'],
            'mail.mailers.smtp.port' => (int) ($s['port'] ?: 587),
            'mail.mailers.smtp.username' => $s['username'] ?: null,
            'mail.mailers.smtp.password' => $s['password'] ?: null,
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => $s['from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $s['from_name'] ?: config('mail.from.name'),
        ]);
    }

    /** A blank password keeps the saved one. */
    public static function save(array $values): void
    {
        foreach (self::FIELDS as $field) {
            $value = trim((string) ($values[$field] ?? ''));
            if ($field === 'password') {
                if ($value === '') {
                    continue;
                }
                $value = Crypt::encryptString($value);
            }
            Setting::updateOrCreate(['key' => 'mail.'.$field], ['value' => $value]);
        }
        Cache::forget(self::CACHE);
    }

    public static function clear(): void
    {
        Setting::where('key', 'like', 'mail.%')->delete();
        Cache::forget(self::CACHE);
    }
}
