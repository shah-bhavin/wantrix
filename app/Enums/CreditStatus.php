<?php

namespace App\Enums;

enum CreditStatus: string
{
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Active', self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Posted => 'emerald', self::Cancelled => 'slate',
        };
    }
}