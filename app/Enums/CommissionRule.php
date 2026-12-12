<?php

namespace App\Enums;

enum CommissionRule: string
{
    case FirstPayment = 'first_payment';
    case EveryPayment = 'every_payment';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::FirstPayment => 'First payment only',
            self::EveryPayment => 'Every payment (renewals too)',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::FirstPayment => 'slate',
            self::EveryPayment => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
