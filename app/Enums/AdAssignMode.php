<?php

namespace App\Enums;

enum AdAssignMode: string
{
    case None = 'none';
    case User = 'user';
    case RoundRobin = 'round_robin';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Do not assign',
            self::User => 'Assign to one person',
            self::RoundRobin => 'Share equally between people (round robin)',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
