<?php

namespace App\Support;

/** The small decisions of the Meta Ads rules, kept free of Laravel so they are easy to read and test. */
final class AdMatcher
{
    /** "a, b\nc" -> ['a','b','c'] */
    public static function list(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string) $value)), fn ($v) => $v !== ''));
    }

    /** Does a rule's "which ads" setting fit this ad / message / form? */
    public static function matches(string $type, ?string $value, array $data): bool
    {
        $items = self::list($value);

        return match ($type) {
            'all' => true,
            'ad_id' => in_array((string) ($data['ad_id'] ?? ''), $items, true),
            'form_id' => in_array((string) ($data['form_id'] ?? ''), $items, true),
            'headline' => self::containsAny(trim(($data['headline'] ?? '').' '.($data['body'] ?? '')), $items),
            'message' => self::containsAny((string) ($data['message'] ?? ''), $items),
            default => false,
        };
    }

    public static function containsAny(string $text, array $words): bool
    {
        foreach ($words as $w) {
            if ($w !== '' && mb_stripos($text, $w) !== false) {
                return true;
            }
        }
        return false;
    }

    /** Working-hours window, "HH:MM". Empty = always. Windows that pass midnight (22:00 to 06:00) work too. */
    public static function inHours(?string $from, ?string $to, string $now): bool
    {
        if (! $from || ! $to) {
            return true;
        }
        return $from <= $to ? ($now >= $from && $now <= $to) : ($now >= $from || $now <= $to);
    }

    /** A template needs exactly N values: cut the extra ones, fill the missing ones with "-". */
    public static function fitVars(array $values, int $count): array
    {
        return array_slice(array_pad(array_values($values), $count, '-'), 0, $count);
    }

    /** Round robin: the next person in the list after the one who got the last lead. */
    public static function nextInPool(array $pool, ?int $lastId): ?int
    {
        $pool = array_values(array_unique(array_map('intval', $pool)));
        if (! $pool) {
            return null;
        }
        $i = $lastId === null ? false : array_search($lastId, $pool, true);
        return $pool[($i === false ? 0 : $i + 1) % count($pool)];
    }

    /**
     * Meta sends lead answers as [{name:"full_name", values:["Ravi"]}, ...].
     * @return array{name:?string, phone:?string, email:?string, answers:array<string,string>}
     */
    public static function parseLead(array $fieldData): array
    {
        $answers = [];
        foreach ($fieldData as $f) {
            $key = strtolower((string) ($f['name'] ?? ''));
            if ($key !== '') {
                $answers[$key] = trim((string) (is_array($f['values'] ?? null) ? ($f['values'][0] ?? '') : ($f['values'] ?? '')));
            }
        }

        $phone = null;
        foreach (['phone_number', 'phone', 'mobile_number', 'mobile', 'whatsapp_number', 'whatsapp'] as $key) {
            if (! empty($answers[$key])) {
                $phone = $answers[$key];
                break;
            }
        }
        $name = $answers['full_name'] ?? trim(($answers['first_name'] ?? '').' '.($answers['last_name'] ?? ''));

        return ['name' => $name !== '' ? $name : null, 'phone' => $phone, 'email' => $answers['email'] ?? null, 'answers' => $answers];
    }
}
