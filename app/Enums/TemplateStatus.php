<?php

namespace App\Enums;

enum TemplateStatus: string
{
    case Approved = 'approved';
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Paused = 'paused';
    case Disabled = 'disabled';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Approved',
            self::Pending => 'Pending review',
            self::Rejected => 'Rejected',
            self::Paused => 'Paused',
            self::Disabled => 'Disabled',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Approved => 'emerald',
            self::Pending => 'amber',
            self::Rejected => 'red',
            self::Paused => 'amber',
            self::Disabled => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public static function fromMeta(?string $status): self
    {
        return self::tryFrom(strtolower((string) $status)) ?? self::Pending;
    }
}
