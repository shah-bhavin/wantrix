<?php

namespace App\Enums;

enum CreditType: string
{
    case Reward = 'reward';
    case Used = 'used';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Reward => 'Referral reward', self::Used => 'Used on a bill', self::Adjustment => 'Admin adjustment',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reward => 'emerald', self::Used => 'blue', self::Adjustment => 'violet',
        };
    }
}