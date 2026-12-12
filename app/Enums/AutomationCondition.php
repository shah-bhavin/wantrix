<?php

namespace App\Enums;

enum AutomationCondition: string
{
    case HasTag = 'has_tag';
    case NotHasTag = 'not_has_tag';
    case WithinHours = 'within_hours';
    case OutsideHours = 'outside_hours';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::HasTag => 'Contact has tag',
            self::NotHasTag => 'Contact does not have tag',
            self::WithinHours => 'Inside working hours',
            self::OutsideHours => 'Outside working hours (away)',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::HasTag => 'slate',
            self::NotHasTag => 'slate',
            self::WithinHours => 'slate',
            self::OutsideHours => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
