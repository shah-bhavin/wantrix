<?php

namespace App\Enums;

enum AiProvider: string
{
    case OpenAi = 'openai';
    case Anthropic = 'anthropic';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'OpenAI',
            self::Anthropic => 'Anthropic (Claude)',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::OpenAi => 'slate',
            self::Anthropic => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
