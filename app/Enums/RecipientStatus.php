<?php

namespace App\Enums;

enum RecipientStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Skipped = 'skipped';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Read => 'Read',
            self::Failed => 'Failed',
            self::Skipped => 'Skipped',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'slate',
            self::Sent => 'blue',
            self::Delivered => 'emerald',
            self::Read => 'emerald',
            self::Failed => 'red',
            self::Skipped => 'amber',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public function rank(): int
    {
        return match ($this) {
            self::Pending, self::Failed, self::Skipped => 0, self::Sent => 1, self::Delivered => 2, self::Read => 3,
        };
    }
}
