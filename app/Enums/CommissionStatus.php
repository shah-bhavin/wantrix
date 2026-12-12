<?php

namespace App\Enums;

enum CommissionStatus: string
{
    case Pending = 'pending';
    case Payable = 'payable';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'On hold',
            self::Payable => 'Ready to pay',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Payable => 'blue',
            self::Paid => 'emerald',
            self::Cancelled => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
