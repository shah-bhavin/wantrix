<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Closed = 'closed';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Pending => 'Needs a person',
            self::Closed => 'Closed',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Open => 'emerald',
            self::Pending => 'amber',
            self::Closed => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public function isActive(): bool
    {
        return $this !== self::Closed;
    }
}
