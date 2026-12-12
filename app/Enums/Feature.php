<?php

namespace App\Enums;

enum Feature: string
{
    case Campaigns = 'campaigns';
    case Automations = 'automations';
    case Ai = 'ai';
    case Integrations = 'integrations';
    case Api = 'api';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::Campaigns => 'Broadcast campaigns',
            self::Automations => 'Automations',
            self::Ai => 'AI bot & knowledge base',
            self::Integrations => 'Website & Shopify integrations',
            self::Api => 'API, webhooks & MCP',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Campaigns => 'slate',
            self::Automations => 'slate',
            self::Ai => 'slate',
            self::Integrations => 'slate',
            self::Api => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
