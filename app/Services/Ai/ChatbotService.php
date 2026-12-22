<?php

namespace App\Services\Ai;

use App\Enums\ConversationStatus;
use App\Enums\MessageSource;
use App\Enums\MessageType;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Services\Whatsapp\MessageSender;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** The AI assistant: answers customers from the knowledge base, or hands the chat to a person. */
class ChatbotService
{
    public function __construct(protected MessageSender $sender) {}

    /** Answer the customer's latest message automatically (if the bot is on for this business and chat). */
    public function autoReply(Conversation $c): void
    {
        $settings = AiSetting::first();
        if (! $settings || ! $settings->auto_reply_enabled || ! $settings->api_key || ! $c->bot_enabled || ! $c->windowOpen()) {
            return;
        }
        if (! $c->contact->opted_in) {
            return;
        }
        if ($c->bot_replies_count >= max(1, $settings->max_replies)) {
            $this->handOverToPerson($c, $settings);
            return;
        }

        try {
            $reply = $this->generate($c, $settings);
        } catch (Throwable $e) {
            Log::warning('AI auto-reply failed: '.$e->getMessage());
            return;
        }
        if ($reply === '') {
            return;
        }
        if (str_contains($reply, '[HANDOFF]')) {
            $this->handOverToPerson($c, $settings);
            return;
        }

        $this->sender->text($c, $reply, MessageSource::Bot);
        $c->increment('bot_replies_count');
    }

    /** "AI draft" button for team members: returns a suggested reply, sends nothing. */
    public function draft(Conversation $c): string
    {
        $settings = AiSetting::first();
        if (! $settings || ! $settings->api_key) {
            throw new RuntimeException('Add your AI key under Settings, then AI assistant first.');
        }
        return trim(str_replace('[HANDOFF]', '', $this->generate($c, $settings)));
    }

    protected function handOverToPerson(Conversation $c, AiSetting $settings): void
    {
        $c->update(['bot_enabled' => false, 'status' => ConversationStatus::Pending]);
        try {
            $this->sender->text($c, $settings->handoff_message ?: "Thanks! I'm connecting you with a teammate who will reply shortly.", MessageSource::Bot);
        } catch (Throwable) {
            // The chat is already marked "needs a person", that is the important part.
        }
    }

    protected function generate(Conversation $c, AiSetting $settings): string
    {
        $recent = $c->messages()->whereIn('type', [MessageType::Text->value, MessageType::Button->value, MessageType::Interactive->value])
            ->whereNull('revoked_at')->latest('id')->limit(12)->get()->reverse()->values();

        // Build the chat history. The AI needs it to start with the customer and alternate roles.
        $chat = [];
        foreach ($recent as $m) {
            $role = $m->isOutgoing() ? 'assistant' : 'user';
            if (! $chat && $role === 'assistant') {
                continue;
            }
            if ($chat && end($chat)['role'] === $role) {
                $chat[count($chat) - 1]['content'] .= "\n".$m->body;
            } else {
                $chat[] = ['role' => $role, 'content' => (string) $m->body];
            }
        }
        if (! $chat) {
            return '';
        }

        $lastQuestion = collect($chat)->where('role', 'user')->last()['content'] ?? '';
        $knowledge = KnowledgeSearch::context($lastQuestion);

        $system = trim(($settings->system_prompt ?: 'You are a friendly, concise customer support assistant on WhatsApp.')
            ."\n\nRules: keep replies short, plain text only (no markdown). Answer only from the knowledge below or common sense about the business."
            .' If you do not know, or the customer asks for a human, reply with exactly [HANDOFF].'
            .($knowledge ? "\n\nKnowledge base:\n".$knowledge : "\n\n(No knowledge base entry matched this question.)")
            ."\n\nCustomer name: ".($c->contact->name ?: 'unknown'));

        return AiClient::complete($settings, $system, $chat);
    }
}
