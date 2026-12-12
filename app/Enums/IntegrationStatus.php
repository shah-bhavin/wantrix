<?php

namespace App\Enums;

enum IntegrationStatus: string
{
    case Ok = 'ok';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case Rejected = 'rejected';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Failed => 'Failed',
            self::Skipped => 'Skipped',
            self::Rejected => 'Rejected',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Ok => 'emerald',
            self::Failed => 'red',
            self::Skipped => 'amber',
            self::Rejected => 'red',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
