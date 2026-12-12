<?php

namespace App\Enums;

enum AutomationTrigger: string
{
    case Keyword = 'keyword';
    case NewContact = 'new_contact';
    case AnyMessage = 'any_message';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Keyword => 'A message contains a keyword',
            self::NewContact => 'A new contact messages us (welcome)',
            self::AnyMessage => 'Any message arrives',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Keyword => 'blue',
            self::NewContact => 'emerald',
            self::AnyMessage => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
