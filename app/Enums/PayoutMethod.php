<?php

namespace App\Enums;

enum PayoutMethod: string
{
    case Upi = 'upi';
    case Bank = 'bank';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Upi => 'UPI',
            self::Bank => 'Bank transfer',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Upi => 'slate',
            self::Bank => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
