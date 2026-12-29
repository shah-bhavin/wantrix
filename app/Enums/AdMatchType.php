<?php

namespace App\Enums;

enum AdMatchType: string
{
    case All = 'all';
    case AdId = 'ad_id';
    case Headline = 'headline';
    case Message = 'message';
    case FormId = 'form_id';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Every ad',
            self::AdId => 'Only these ad IDs',
            self::Headline => 'Ad headline or text contains',
            self::Message => 'First message contains',
            self::FormId => 'Only these lead form IDs',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
