<?php

namespace App\Enums;

enum MessageSource: string
{
    case Contact = 'contact';
    case User = 'user';
    case Bot = 'bot';
    case Automation = 'automation';
    case Campaign = 'campaign';
    case Api = 'api';
    case Webhook = 'webhook';
    case Shopify = 'shopify';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Contact => 'Customer',
            self::User => 'Team member',
            self::Bot => 'AI bot',
            self::Automation => 'Automation',
            self::Campaign => 'Campaign',
            self::Api => 'API',
            self::Webhook => 'Website webhook',
            self::Shopify => 'Shopify',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Contact => 'slate',
            self::User => 'emerald',
            self::Bot => 'violet',
            self::Automation => 'blue',
            self::Campaign => 'amber',
            self::Api => 'slate',
            self::Webhook => 'slate',
            self::Shopify => 'emerald',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
