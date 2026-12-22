<?php

namespace App\Enums;

enum BotTrigger: string
{
    case Keyword = 'keyword';
    case FirstMessage = 'first_message';
    case Default = 'default';

    public function label(): string
    {
        return match ($this) {
            self::Keyword => 'A message contains a keyword',
            self::FirstMessage => 'A new customer writes for the first time',
            self::Default => 'Nothing else matched (default reply)',
        };
    }
}
