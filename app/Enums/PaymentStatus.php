<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Created = 'created';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Not paid yet',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Created => 'slate',
            self::Paid => 'emerald',
            self::Failed => 'red',
            self::Refunded => 'amber',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
