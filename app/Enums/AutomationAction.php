<?php

namespace App\Enums;

enum AutomationAction: string
{
    case SendText = 'send_text';
    case SendTemplate = 'send_template';
    case AddTag = 'add_tag';
    case RemoveTag = 'remove_tag';
    case Assign = 'assign';
    case Wait = 'wait';
    case CreateDeal = 'create_deal';
    case Webhook = 'webhook';
    case DisableBot = 'disable_bot';
    case EnableBot = 'enable_bot';
    case Close = 'close';

    /** Human friendly name shown on screen. */
    public function label(): string
    {
        return match ($this) {
            self::SendText => 'Send text',
            self::SendTemplate => 'Send template',
            self::AddTag => 'Add tag',
            self::RemoveTag => 'Remove tag',
            self::Assign => 'Assign to team member',
            self::Wait => 'Wait',
            self::CreateDeal => 'Create deal',
            self::Webhook => 'Call webhook',
            self::DisableBot => 'Hand over to a person (bot off)',
            self::EnableBot => 'Turn bot back on',
            self::Close => 'Close conversation',
        };
    }

    /** Tailwind colour name used for badges. */
    public function color(): string
    {
        return match ($this) {
            self::SendText => 'slate',
            self::SendTemplate => 'slate',
            self::AddTag => 'slate',
            self::RemoveTag => 'slate',
            self::Assign => 'slate',
            self::Wait => 'slate',
            self::CreateDeal => 'slate',
            self::Webhook => 'slate',
            self::DisableBot => 'slate',
            self::EnableBot => 'slate',
            self::Close => 'slate',
        };
    }

    /** ['value' => 'Label'] pairs for <select> boxes. */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }

}
