<?php

namespace App\Enums;

enum AdAppliesTo: string
{
    case ClickToWhatsapp = 'click_to_whatsapp';
    case LeadForm = 'lead_form';

    public function label(): string
    {
        return match ($this) {
            self::ClickToWhatsapp => 'Click-to-WhatsApp ad (the customer messages you)',
            self::LeadForm => 'Lead form ad (the customer fills a form)',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
