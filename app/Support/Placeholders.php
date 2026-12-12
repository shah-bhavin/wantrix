<?php

namespace App\Support;

/** Fills {{dot.path}} placeholders from a decoded JSON / form payload. Numeric path parts index arrays (line_items.0.title). */
class Placeholders
{
    public static function fill(string $template, array $data): string
    {
        return preg_replace_callback('/\{\{\s*([\w.\-]+)\s*\}\}/', function ($m) use ($data) {
            $v = data_get($data, $m[1]);
            return is_scalar($v) ? (string) $v : '';
        }, $template);
    }

    /** Same as fill(), but safe as a WhatsApp template parameter: no newlines/tabs/long gaps, never empty. */
    public static function param(string $template, array $data): string
    {
        $v = trim(preg_replace('/\s+/', ' ', self::fill($template, $data)));
        return $v === '' ? '-' : mb_substr($v, 0, 1000);
    }
}
