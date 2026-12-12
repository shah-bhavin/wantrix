<?php

namespace App\Enums;

enum UserType: string
{
    case SuperAdmin = 'super_admin';
    case Agent = 'agent';
    case Vendor = 'vendor';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Agent => 'Agent',
            self::Vendor => 'Business user',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::SuperAdmin => 'violet',
            self::Agent => 'blue',
            self::Vendor => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    /** Where this kind of user lands after login. */
    public function home(): string
    {
        return match ($this) {
            self::SuperAdmin => '/admin',
            self::Agent => '/agent',
            self::Vendor => '/dashboard',
        };
    }
}
