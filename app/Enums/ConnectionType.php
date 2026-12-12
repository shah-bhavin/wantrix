<?php

namespace App\Enums;

enum ConnectionType: string
{
    case Manual = 'manual';
    case Embedded = 'embedded';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Embedded => 'Embedded Signup',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Manual => 'slate',
            self::Embedded => 'blue',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
