<?php

namespace App\Enums;

enum AdCustomerAction: string
{
    case None = 'none';
    case Text = 'text';
    case Bot = 'bot';
    case Template = 'template';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Do not message the customer',
            self::Text => 'Send a text message',
            self::Bot => 'Start a chatbot',
            self::Template => 'Send an approved template',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
