<?php

namespace App\Enums;

enum ApiKeyRole: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case Viewer = 'viewer';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Operator => 'Read and send',
            self::Viewer => 'Read only',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Admin => 'violet',
            self::Operator => 'blue',
            self::Viewer => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public function canWrite(): bool
    {
        return $this !== self::Viewer;
    }
}
