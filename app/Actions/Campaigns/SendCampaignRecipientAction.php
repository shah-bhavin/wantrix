<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Enums\ConversationStatus;
use App\Enums\MessageSource;
use App\Enums\RecipientStatus;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Conversation;
use App\Services\Automation\AutomationEngine;
use App\Services\Webhooks\OutboundWebhookDispatcher;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;

/** Sends the campaign message to ONE contact, records the result, and completes the campaign after the last one. */
class SendCampaignRecipientAction
{
    public function __construct(protected MessageSender $sender, protected AutomationEngine $engine) {}

    public function execute(int $recipientId): void
    {
        $recipient = CampaignRecipient::with('contact')->find($recipientId);
        if (! $recipient || $recipient->status !== RecipientStatus::Pending) {
            return;
        }
        $campaign = Campaign::with('template', 'account')->find($recipient->campaign_id);
        if (! $campaign) {
            return;
        }

        try {
            $conversation = Conversation::firstOrCreate(
                ['whatsapp_account_id' => $campaign->whatsapp_account_id, 'contact_id' => $recipient->contact_id],
                ['status' => ConversationStatus::Open, 'last_message_at' => now()]
            );
            $conversation->setRelation('contact', $recipient->contact)->setRelation('account', $campaign->account);

            $vars = array_map(fn ($v) => $this->engine->fill((string) $v, $conversation), $campaign->variables ?? []);
            $message = $this->sender->template($conversation, $campaign->template, $vars, MessageSource::Campaign);
            $recipient->update(['status' => RecipientStatus::Sent, 'message_id' => $message->id]);
        } catch (SendBlockedException $e) {
            $recipient->update(['status' => RecipientStatus::Skipped, 'error' => $e->getMessage()]);
        } catch (CloudApiException $e) {
            $recipient->update(['status' => RecipientStatus::Failed, 'error' => $e->getMessage()]);
        }

        if ($campaign->status === CampaignStatus::Running && ! $campaign->recipients()->where('status', RecipientStatus::Pending->value)->exists()) {
            $campaign->update(['status' => CampaignStatus::Completed, 'completed_at' => now()]);
            OutboundWebhookDispatcher::dispatch('campaign.completed', ['id' => $campaign->id, 'name' => $campaign->name] + $campaign->stats());
        }
    }
}
