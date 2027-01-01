<?php

namespace App\Services\Whatsapp;

use App\Actions\Ads\RecordAdReferralAction;
use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageSource;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\RecipientStatus;
use App\Jobs\ProcessInboundMessageJob;
use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WhatsappAccount;
use App\Services\Webhooks\OutboundWebhookDispatcher;
use App\Support\VendorContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Turns what Meta sends us (the webhook) into rows: contacts, conversations and messages.
 * Meta sends two kinds of news: "statuses" (your message was delivered/read) and "messages" (a customer wrote to you).
 */
class InboundMessageProcessor
{
    /** Customer replies with one of these words = they do not want marketing messages. */
    protected const OPT_OUT_WORDS = ['stop', 'unsubscribe', 'cancel', 'stopall'];

    public function handle(WhatsappAccount $account, array $payload): void
    {
        VendorContext::run($account->vendor_id, function () use ($account, $payload) {
            $account->forceFill(['last_webhook_at' => now()])->saveQuietly();   // proof that Meta can reach us

            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $numberId = $value['metadata']['phone_number_id'] ?? null;
                    if ($numberId && $numberId !== $account->phone_number_id) {
                        continue;                                              // news about a different number
                    }

                    $profileNames = [];
                    foreach ($value['contacts'] ?? [] as $c) {
                        $profileNames[$c['wa_id'] ?? ''] = $c['profile']['name'] ?? null;
                    }

                    foreach ($value['statuses'] ?? [] as $status) {
                        $this->handleStatus($status);
                    }
                    foreach ($value['messages'] ?? [] as $message) {
                        $this->handleIncomingMessage($account, $message, $profileNames[$message['from'] ?? ''] ?? null);
                    }
                }
            }
        });
    }

    /** "Your message was sent / delivered / read / failed". */
    protected function handleStatus(array $s): void
    {
        $new = MessageStatus::tryFrom((string) ($s['status'] ?? ''));
        if (! in_array($new, [MessageStatus::Sent, MessageStatus::Delivered, MessageStatus::Read, MessageStatus::Failed], true)) {
            return;
        }
        $message = Message::where('wamid', $s['id'] ?? '')->first();
        if (! $message) {
            return;
        }
        // Never go backwards (e.g. do not turn "read" back into "delivered").
        if ($new !== MessageStatus::Failed && $message->status->rank() >= $new->rank()) {
            return;
        }

        $time = isset($s['timestamp']) ? Carbon::createFromTimestamp((int) $s['timestamp']) : now();
        $update = ['status' => $new];
        if ($new === MessageStatus::Delivered) {
            $update['delivered_at'] = $time;
        }
        if ($new === MessageStatus::Read) {
            $update['read_at'] = $time;
            $update['delivered_at'] = $message->delivered_at ?? $time;
        }
        if ($new === MessageStatus::Failed) {
            $update['error'] = $s['errors'][0]['title'] ?? $s['errors'][0]['message'] ?? 'Delivery failed';
        }
        $message->update($update);

        CampaignRecipient::where('message_id', $message->id)->first()?->update([
            'status' => RecipientStatus::from($new->value), 'error' => $update['error'] ?? null,
        ]);

        OutboundWebhookDispatcher::dispatch('message.status', ['wamid' => $message->wamid, 'status' => $new->value, 'message_id' => $message->id]);
    }

    /** "A customer wrote to you". */
    protected function handleIncomingMessage(WhatsappAccount $account, array $m, ?string $profileName): void
    {
        $wamid = $m['id'] ?? null;
        $wa = preg_replace('/\D+/', '', (string) ($m['from'] ?? ''));
        if (! $wamid || $wa === '' || Message::where('wamid', $wamid)->exists()) {
            return;                                                            // nothing to do, or Meta sent it twice
        }

        // The customer deleted a message (or edited one, or sent a type WhatsApp does not pass on). These are NOT new chat bubbles.
        if (($m['type'] ?? '') === 'revoke') {
            $this->hideMessage($m['revoke']['original_message_id'] ?? null);          // exact: only sent for WhatsApp Business app (coexistence) users
            return;
        }
        if (($m['type'] ?? '') === 'unsupported') {
            $this->handleUnsupported($account, $m, $wa);
            return;
        }

        $contact = Contact::firstOrCreate(['wa_id' => $wa], ['name' => $profileName, 'source' => 'inbound']);
        $isNewContact = $contact->wasRecentlyCreated;
        if ($profileName && ! $contact->name) {
            $contact->update(['name' => $profileName]);
        }

        $conversation = Conversation::firstOrCreate(
            ['whatsapp_account_id' => $account->id, 'contact_id' => $contact->id],
            ['status' => ConversationStatus::Open, 'last_message_at' => now()]
        );

        $type = MessageType::fromWhatsapp($m['type'] ?? 'text');
        [$body, $payload] = $this->readContent($type, $m);

        $message = Message::create([
            'conversation_id' => $conversation->id, 'whatsapp_account_id' => $account->id, 'wamid' => $wamid,
            'direction' => MessageDirection::In, 'type' => $type, 'body' => $body, 'payload' => $payload,
            'status' => MessageStatus::Received, 'source' => MessageSource::Contact,
            'sent_at' => isset($m['timestamp']) ? Carbon::createFromTimestamp((int) $m['timestamp']) : now(),
        ]);

        // A closed chat opens again when the customer writes.
        $conversation->update([
            'last_inbound_at' => now(), 'last_message_at' => now(), 'unread_count' => $conversation->unread_count + 1,
            'status' => $conversation->status === ConversationStatus::Closed ? ConversationStatus::Open : $conversation->status,
        ]);
        $contact->update(['last_message_at' => now()]);

        if ($type === MessageType::Text && in_array(mb_strtolower(trim((string) $body)), self::OPT_OUT_WORDS, true)) {
            $contact->update(['opted_in' => false]);
        }

        if ($isNewContact) {
            OutboundWebhookDispatcher::dispatch('contact.created', ['id' => $contact->id, 'wa_id' => $contact->wa_id, 'name' => $contact->name]);
        }
        OutboundWebhookDispatcher::dispatch('message.received', $message->toApi() + ['from' => $contact->wa_id, 'name' => $contact->name]);

        // The customer came from a Click-to-WhatsApp ad: Meta adds a "referral" (which ad, headline, click id) to the first message.
        $adReferralId = null;
        if (! empty($m['referral']) && is_array($m['referral'])) {
            $adReferralId = app(RecordAdReferralAction::class)->execute($conversation, $contact, $message, $m['referral'])->id;
        }

        // The customer's first message holds [ref:CODE]: a QR code, link or website button of ours started this chat.
        app(\App\Services\Links\QuickLinkTracker::class)->track($conversation, $contact, $message);

        // Ad rules, chatbots, automations and the AI bot run in the background, and only for businesses with an active plan.
        if ($account->vendor->hasAccess()) {
            ProcessInboundMessageJob::dispatch($account->vendor_id, $message->id, $isNewContact, $adReferralId);
        }
    }

    /** Mark one message as deleted by its WhatsApp id. */
    protected function hideMessage(?string $wamid): void
    {
        if ($wamid) {
            Message::where('wamid', $wamid)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }
    }

    /**
     * Meta sends an "unsupported message" (error 131051) when a customer deletes a message, edits one, or sends a poll/pin.
     * Meta does NOT say which message was deleted, so for a delete we hide the customer's latest message in that chat.
     */
    protected function handleUnsupported(WhatsappAccount $account, array $m, string $wa): void
    {
        if (! empty($m['id']) && ! Cache::add('wantrix:unsupported:'.$m['id'], 1, now()->addDays(3))) {
            return;                                                                  // Meta delivered the same event twice
        }

        $contact = Contact::where('wa_id', $wa)->first();
        $conversation = $contact ? Conversation::where('whatsapp_account_id', $account->id)->where('contact_id', $contact->id)->first() : null;
        if (! $conversation) {
            return;
        }

        $category = strtolower((string) ($m['unsupported']['type'] ?? ''));
        \Illuminate\Support\Facades\Log::info('wantrix.unsupported-message', ['wa_id' => $wa, 'payload' => $m]);     // shows exactly what Meta sent

        // Meta does not say WHICH message was deleted. "Delete for everyone" arrives as an empty or unknown unsupported message,
        // so we hide the customer's latest message in this chat.
        if (in_array($category, ['', 'unknown', 'unsupported', 'revoke', 'revoked', 'delete', 'deleted', 'message_deleted', 'deleted_message'], true)) {
            Message::where('conversation_id', $conversation->id)->where('direction', MessageDirection::In->value)->whereNull('revoked_at')
                ->where('created_at', '>=', now()->subHours((int) config('wantrix.deleted_message_window_hours', 48)))
                ->latest('id')->limit(1)->get()->each->update(['revoked_at' => now()]);
            return;
        }

        $text = $category === 'edit'
            ? '✏️ The customer edited an earlier message. WhatsApp does not send the new text to business apps.'
            : '⚠️ The customer sent something WhatsApp cannot pass on ('.str_replace('_', ' ', (string) $category).'). Ask them to type it as a normal message.';

        Message::create([
            'conversation_id' => $conversation->id, 'whatsapp_account_id' => $account->id, 'wamid' => $m['id'] ?? null,
            'direction' => MessageDirection::In, 'type' => MessageType::System, 'body' => $text, 'status' => MessageStatus::Received, 'source' => MessageSource::Contact,
        ]);
        $conversation->update(['last_message_at' => now()]);
    }

    /** @return array{0: ?string, 1: ?array} text to show + extra data (media id etc.) */
    protected function readContent(MessageType $type, array $m): array
    {
        $body = match ($type) {
            MessageType::Text => $m['text']['body'] ?? '',
            MessageType::Button => $m['button']['text'] ?? '',
            MessageType::Interactive => $m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? '',
            MessageType::Image, MessageType::Video, MessageType::Document => $m[$type->value]['caption'] ?? $type->preview(),
            MessageType::Location => trim(($m['location']['name'] ?? 'Location').' '.($m['location']['latitude'] ?? '').','.($m['location']['longitude'] ?? '')),
            MessageType::Reaction => $m['reaction']['emoji'] ?? '',
            default => $type->preview(),
        };
        // Keep the id of a tapped button / list row, chatbot flows need it to know what the customer chose.
        $payload = match (true) {
            $type->hasMediaFile(), $type === MessageType::Location => $m[$type->value] ?? null,
            $type === MessageType::Interactive => $m['interactive']['button_reply'] ?? $m['interactive']['list_reply'] ?? null,
            $type === MessageType::Button => ['id' => $m['button']['payload'] ?? null, 'title' => $m['button']['text'] ?? null],
            default => null,
        };
        return [$body, $payload];
    }

}
