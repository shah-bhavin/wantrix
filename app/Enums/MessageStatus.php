<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Received = 'received';
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Queued => 'Queued',
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Read => 'Read',
            self::Failed => 'Failed',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Received => 'slate',
            self::Queued => 'slate',
            self::Sent => 'blue',
            self::Delivered => 'emerald',
            self::Read => 'emerald',
            self::Failed => 'red',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    /** Used so a late "sent" update can never overwrite "read". */
    public function rank(): int
    {
        return match ($this) {
            self::Received, self::Failed => 0, self::Queued => 0, self::Sent => 1, self::Delivered => 2, self::Read => 3,
        };
    }

    public function ticks(): string
    {
        return match ($this) {
            self::Queued => '⏳', self::Sent => '✓', self::Delivered => '✓✓', self::Read => '✓✓', self::Failed => '⚠', default => '',
        };
    }
}
