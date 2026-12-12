<?php

namespace App\Services\Whatsapp;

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

        // Automations and the AI bot run in the background, and only for businesses with an active plan.
        if ($account->vendor->hasAccess()) {
            ProcessInboundMessageJob::dispatch($account->vendor_id, $message->id, $isNewContact);
        }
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
        $payload = ($type->hasMediaFile() || $type === MessageType::Location) ? ($m[$type->value] ?? null) : null;
        return [$body, $payload];
    }
}
