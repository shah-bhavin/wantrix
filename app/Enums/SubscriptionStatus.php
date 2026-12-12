<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Trial',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Trial => 'blue',
            self::Active => 'emerald',
            self::Expired => 'red',
            self::Cancelled => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    /** Can the business use the app right now? */
    public function grantsAccess(): bool
    {
        return in_array($this, [self::Trial, self::Active], true);
    }

    /** Raw values for database queries. */
    public static function liveValues(): array
    {
        return [self::Trial->value, self::Active->value];
    }
}
