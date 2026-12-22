<?php

namespace App\Services\Whatsapp;

use App\Enums\MessageDirection;
use App\Enums\MessageSource;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\TemplateStatus;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Billing\UsageService;
use App\Services\Webhooks\OutboundWebhookDispatcher;

/**
 * The ONE place every outgoing WhatsApp message goes through (inbox, campaigns, bot, automations, API...).
 * It checks the rules first (subscription, 24-hour window, limits), saves the message, then calls Meta.
 */
class MessageSender
{
    public function __construct(protected UsageService $usage) {}

    public function text(Conversation $c, string $body, MessageSource $source = MessageSource::User, ?int $userId = null): Message
    {
        $this->assertWindowOpen($c);
        return $this->deliver($c, MessageType::Text, $body, CloudApi::textPayload($c->contact->wa_id, $body), null, $source, $userId);
    }

    /** Buttons or a list menu (the payload comes from CloudApi::buttonsPayload / listPayload). Only inside the 24-hour window. */
    public function interactive(Conversation $c, string $displayText, array $payload, array $stored, MessageSource $source = MessageSource::Bot): Message
    {
        $this->assertWindowOpen($c);
        return $this->deliver($c, MessageType::Interactive, $displayText, $payload, $stored, $source, null);
    }

    public function media(Conversation $c, MessageType $type, string $url, ?string $caption, ?string $filename,
        MessageSource $source = MessageSource::User, ?int $userId = null): Message
    {
        $this->assertWindowOpen($c);
        return $this->deliver($c, $type, $caption ?: '['.$type->value.']',
            CloudApi::mediaPayload($c->contact->wa_id, $type->value, $url, $caption, $filename), ['url' => $url, 'filename' => $filename], $source, $userId);
    }

    public function template(Conversation $c, Template $t, array $vars, MessageSource $source = MessageSource::User, ?int $userId = null): Message
    {
        if ($t->status !== TemplateStatus::Approved) {
            throw new SendBlockedException("Template \"{$t->name}\" is not approved by Meta yet.");
        }
        if (! $c->contact->opted_in) {
            throw new SendBlockedException('This contact has opted out (replied STOP).');
        }
        return $this->deliver($c, MessageType::Template, $t->render($vars),
            CloudApi::templatePayload($c->contact->wa_id, $t->name, $t->language, $vars), ['template' => $t->name, 'vars' => $vars], $source, $userId);
    }

    /** Quick-reply buttons (max 3). Used by chatbot flows. */
    public function buttons(Conversation $c, string $text, array $buttons, MessageSource $source = MessageSource::Bot): Message
    {
        $this->assertWindowOpen($c);
        return $this->deliver($c, MessageType::Interactive, $text, CloudApi::buttonsPayload($c->contact->wa_id, $text, $buttons),
            ['options' => array_column($buttons, 'title')], $source, null);
    }

    /** List menu (max 10 rows). Used by chatbot flows. */
    public function list(Conversation $c, string $text, string $buttonLabel, array $rows, MessageSource $source = MessageSource::Bot): Message
    {
        $this->assertWindowOpen($c);
        return $this->deliver($c, MessageType::Interactive, $text, CloudApi::listPayload($c->contact->wa_id, $text, $buttonLabel, $rows),
            ['options' => array_column($rows, 'title'), 'menu' => $buttonLabel], $source, null);
    }

    public function reaction(Conversation $c, Message $target, string $emoji): void
    {
        if (! $target->wamid) {
            throw new SendBlockedException('That message has no WhatsApp id yet.');
        }
        (new CloudApi($c->account))->send(CloudApi::reactionPayload($c->contact->wa_id, $target->wamid, $emoji));
    }

    // ---------------------------------------------------------------- rules

    protected function assertWindowOpen(Conversation $c): void
    {
        if (! $c->windowOpen()) {
            throw new SendBlockedException('The 24-hour reply window is closed. Send an approved template instead.');
        }
    }

    protected function assertCanSend(WhatsappAccount $account): void
    {
        $vendor = $account->vendor;

        if (! $vendor->hasAccess()) {
            throw new SendBlockedException('Your subscription is not active. Renew your plan to send messages.');
        }
        if (! $account->is_active) {
            throw new SendBlockedException('This WhatsApp number is switched off.');
        }

        $monthly = $vendor->limit('messages_per_month');
        if ($monthly !== null && $this->usage->count($vendor, 'messages_per_month') >= $monthly) {
            throw new SendBlockedException("Your plan allows {$monthly} messages per month and you have used them all. Upgrade to send more.");
        }

        if (! config('wantrix.pacing.enabled')) {
            return;
        }
        if ($account->paused_until && $account->paused_until->isFuture()) {
            throw new SendBlockedException('Sending is paused until '.$account->paused_until->format('H:i').' because too many messages failed in a row.');
        }
        $today = Message::where('whatsapp_account_id', $account->id)->where('direction', MessageDirection::Out->value)
            ->where('status', '!=', MessageStatus::Failed->value)->where('created_at', '>=', today())->count();
        if ($account->daily_send_cap > 0 && $today >= $account->daily_send_cap) {
            throw new SendBlockedException("Daily send limit ({$account->daily_send_cap}) reached for this number.");
        }
    }

    // ---------------------------------------------------------------- sending

    protected function deliver(Conversation $c, MessageType $type, ?string $body, array $payload, ?array $stored,
        MessageSource $source, ?int $userId): Message
    {
        $account = $c->account;
        $this->assertCanSend($account);

        $message = Message::create([
            'conversation_id' => $c->id, 'whatsapp_account_id' => $account->id, 'direction' => MessageDirection::Out,
            'type' => $type, 'body' => $body, 'payload' => $stored, 'status' => MessageStatus::Queued,
            'source' => $source, 'user_id' => $userId,
        ]);

        try {
            $wamid = (new CloudApi($account))->send($payload);
            $message->update(['wamid' => $wamid, 'status' => MessageStatus::Sent, 'sent_at' => now()]);
            if ($account->consecutive_failures > 0) {
                $account->update(['consecutive_failures' => 0]);
            }
        } catch (CloudApiException $e) {
            $message->update(['status' => MessageStatus::Failed, 'error' => $e->getMessage()]);
            $this->recordFailure($account);
            throw $e;
        }

        $c->update(['last_message_at' => now()]);
        OutboundWebhookDispatcher::dispatch('message.sent', $message->toApi() + ['to' => $c->contact->wa_id]);
        return $message;
    }

    /** Too many failures in a row? Pause the number for a while (protects your WhatsApp quality rating). */
    protected function recordFailure(WhatsappAccount $account): void
    {
        $account->increment('consecutive_failures');
        if ($account->consecutive_failures >= config('wantrix.pacing.breaker_threshold')) {
            $account->update(['paused_until' => now()->addMinutes(config('wantrix.pacing.breaker_pause_minutes')), 'consecutive_failures' => 0]);
        }
    }
}
