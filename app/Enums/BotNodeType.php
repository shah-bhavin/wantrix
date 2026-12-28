<?php

namespace App\Enums;

enum BotNodeType: string
{
    case Message = 'message';
    case Media = 'media';
    case Buttons = 'buttons';
    case ListMenu = 'list';
    case Question = 'question';
    case Condition = 'condition';
    case SetVariable = 'set';
    case Api = 'api';
    case Delay = 'delay';
    case Tag = 'tag';
    case Assign = 'assign';
    case Template = 'template';
    case Webhook = 'webhook';
    case GoTo = 'goto';
    case Handoff = 'handoff';
    case End = 'end';

    public function label(): string
    {
        return match ($this) {
            self::Message => 'Send a message', self::Media => 'Send an image / video / document', self::Buttons => 'Ask with buttons (max 3)',
            self::ListMenu => 'Ask with a list menu (max 10)', self::Question => 'Ask a question and save the answer', self::Condition => 'If / else',
            self::SetVariable => 'Set a value', self::Api => 'Call an API and use its answer', self::Delay => 'Wait, then continue',
            self::Tag => 'Add a tag', self::Assign => 'Assign to a team member', self::Template => 'Send a template',
            self::Webhook => 'Send answers to a webhook', self::GoTo => 'Jump to another chatbot', self::Handoff => 'Hand over to a person', self::End => 'End the chatbot',
        };
    }

    /** Does the bot stop here and wait for the customer to answer? */
    public function waits(): bool
    {
        return in_array($this, [self::Buttons, self::ListMenu, self::Question], true);
    }
}
