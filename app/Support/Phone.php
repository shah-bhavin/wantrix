<?php

namespace App\Support;

class Phone
{
    /**
     * Normalises any phone string to WhatsApp's digits-only international format (e.g. 919876543210).
     * "+..." and "00..." are trusted as international. Otherwise the default country code is applied
     * to local numbers (leading 0 stripped; numbers of 10 digits or fewer get the code prefixed).
     */
    public static function normalize(?string $raw, ?string $countryCode = null): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') return null;
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($raw, '+')) {
            // already international
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif ($countryCode) {
            $cc = preg_replace('/\D+/', '', $countryCode);
            $digits = ltrim($digits, '0');
            if (! str_starts_with($digits, $cc) || strlen($digits) <= 10) $digits = $cc.$digits;
        }

        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
    }
}
