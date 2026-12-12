<?php

namespace App\Enums;

enum TemplateCategory: string
{
    case Marketing = 'marketing';
    case Utility = 'utility';
    case Authentication = 'authentication';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Marketing => 'Marketing',
            self::Utility => 'Utility',
            self::Authentication => 'Authentication',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Marketing => 'amber',
            self::Utility => 'blue',
            self::Authentication => 'violet',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

    public static function fromMeta(?string $category): self
    {
        return self::tryFrom(strtolower((string) $category)) ?? self::Marketing;
    }
}
