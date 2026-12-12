<?php

namespace App\Jobs;

use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Vendor;
use App\Enums\Feature;
use App\Services\Ai\ChatbotService;
use App\Services\Automation\AutomationEngine;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInboundMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $messageId, public bool $isNewContact) {}

    /** After a customer message is saved: run automations first, then (if nothing handled it) the AI bot. */
    public function handle(AutomationEngine $automations, ChatbotService $bot): void
    {
        VendorContext::run($this->vendorId, function () use ($automations, $bot) {
            $message = Message::find($this->messageId);
            if (! $message || $message->type === MessageType::Reaction) {
                return;
            }
            $vendor = Vendor::find($this->vendorId);

            $botSilenced = false;
            if ($vendor->canUse(Feature::Automations)) {
                $botSilenced = $automations->handleInbound($message, $this->isNewContact);
            }
            if (! $botSilenced && $vendor->canUse(Feature::Ai)) {
                $conversation = Conversation::with("contact", "account")->find($message->conversation_id);
                if ($conversation) {
                    $bot->autoReply($conversation);
                }
            }
        });
    }
}
