<?php

namespace App\Jobs;

use App\Enums\Feature;
use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Vendor;
use App\Services\Ai\ChatbotService;
use App\Services\Automation\AutomationEngine;
use App\Services\Bot\BotFlowEngine;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInboundMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $messageId, public bool $isNewContact) {}

    /**
     * After a customer message is saved, three helpers get a turn, in this order:
     *   1) chatbot flows (buttons / lists / questions)   2) automations (keyword rules)   3) the AI assistant.
     * As soon as one of them has answered, the next ones stay quiet.
     */
    public function handle(BotFlowEngine $flows, AutomationEngine $automations, ChatbotService $bot): void
    {
        VendorContext::run($this->vendorId, function () use ($flows, $automations, $bot) {
            $message = Message::find($this->messageId);
            if (! $message || $message->type === MessageType::Reaction) {
                return;
            }
            $vendor = Vendor::find($this->vendorId);

            $handled = false;
            if ($vendor->canUse(Feature::Automations)) {
                $handled = $flows->handleInbound($message, $this->isNewContact);
                if (! $handled) {
                    $handled = $automations->handleInbound($message, $this->isNewContact);
                }
            }

            if (! $handled && $vendor->canUse(Feature::Ai)) {
                $conversation = Conversation::with('contact', 'account')->find($message->conversation_id);
                if ($conversation) {
                    $bot->autoReply($conversation);
                }
            }
        });
    }
}
