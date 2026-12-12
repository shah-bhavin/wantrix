<?php

namespace App\Enums;

enum VendorRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Staff = 'staff';
    case Viewer = 'viewer';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Staff => 'Staff',
            self::Viewer => 'Viewer',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Owner => 'violet',
            self::Admin => 'blue',
            self::Staff => 'emerald',
            self::Viewer => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    /** Bigger number = more power. */
    public function rank(): int
    {
        return match ($this) {
            self::Owner => 4, self::Admin => 3, self::Staff => 2, self::Viewer => 1,
        };
    }

    public function atLeast(self $minimum): bool
    {
        return $this->rank() >= $minimum->rank();
    }
}
