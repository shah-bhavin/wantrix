<?php

namespace App\Enums;

enum MessageDirection: string
{
    case In = 'in';
    case Out = 'out';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::In => 'Incoming',
            self::Out => 'Outgoing',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::In => 'slate',
            self::Out => 'emerald',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
