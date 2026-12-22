<?php

namespace App\Enums;

enum BotNodeType: string
{
    case Message = 'message';
    case Buttons = 'buttons';
    case ListMenu = 'list';
    case Question = 'question';
    case Condition = 'condition';
    case Tag = 'tag';
    case Assign = 'assign';
    case Template = 'template';
    case Webhook = 'webhook';
    case Handoff = 'handoff';
    case End = 'end';

    public function label(): string
    {
        return match ($this) {
            self::Message => 'Send a message', self::Buttons => 'Ask with buttons (max 3)', self::ListMenu => 'Ask with a list menu (max 10)',
            self::Question => 'Ask a question and save the answer', self::Condition => 'If / else', self::Tag => 'Add a tag',
            self::Assign => 'Assign to a team member', self::Template => 'Send a template', self::Webhook => 'Call a webhook',
            self::Handoff => 'Hand over to a person', self::End => 'End the flow',
        };
    }

    /** Does the bot stop here and wait for the customer to answer? */
    public function waits(): bool
    {
        return in_array($this, [self::Buttons, self::ListMenu, self::Question], true);
    }
}
