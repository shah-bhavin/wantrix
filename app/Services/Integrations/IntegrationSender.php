<?php

namespace App\Services\Integrations;

use App\Enums\ConversationStatus;
use App\Enums\IntegrationStatus;
use App\Enums\MessageSource;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\IntegrationLog;
use App\Models\Tag;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;

/** Shared by "website webhook" and "Shopify": find or create the contact + chat, send the message, write a log line. */
class IntegrationSender
{
    public function __construct(protected MessageSender $sender) {}

    public function deliver(WhatsappAccount $account, string $wa, ?string $name, ?Template $template, array $vars, ?string $text,
        ?string $tag, MessageSource $source, ?int $sourceId, string $event): IntegrationStatus
    {
        $vendor = $account->vendor;
        $log = fn (IntegrationStatus $s, ?string $detail = null, ?int $messageId = null) => self::log($source->value, $sourceId, $event, $s, $wa, $detail, $messageId);

        $isNew = ! Contact::where('wa_id', $wa)->exists();
        if ($isNew && ! $vendor->hasRoomFor('contacts')) {
            return $log(IntegrationStatus::Skipped, 'Your plan\'s contact limit is reached.');
        }

        $contact = Contact::firstOrCreate(['wa_id' => $wa], ['name' => $name, 'source' => $source->value]);
        if ($name && ! $contact->name) {
            $contact->update(['name' => $name]);
        }
        if ($tag) {
            $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => $tag])->id]);
        }
        if (! $contact->opted_in) {
            return $log(IntegrationStatus::Skipped, 'Contact has opted out (STOP).');
        }

        $conversation = Conversation::firstOrCreate(
            ['whatsapp_account_id' => $account->id, 'contact_id' => $contact->id],
            ['status' => ConversationStatus::Open, 'last_message_at' => now()]
        );
        $conversation->setRelation('contact', $contact)->setRelation('account', $account);

        try {
            $message = $template
                ? $this->sender->template($conversation, $template, $vars, $source)
                : $this->sender->text($conversation, (string) $text, $source);
            return $log(IntegrationStatus::Ok, null, $message->id);
        } catch (SendBlockedException $e) {
            return $log(IntegrationStatus::Skipped, $template ? $e->getMessage() : $e->getMessage().' Use a template for first contact.');
        } catch (CloudApiException $e) {
            return $log(IntegrationStatus::Failed, $e->getMessage());
        }
    }

    public static function log(string $source, ?int $sourceId, string $event, IntegrationStatus $status, ?string $phone,
        ?string $detail = null, ?int $messageId = null): IntegrationStatus
    {
        IntegrationLog::create([
            'source' => $source, 'source_id' => $sourceId, 'event' => $event, 'status' => $status, 'phone' => $phone,
            'detail' => $detail ? mb_substr($detail, 0, 500) : null, 'message_id' => $messageId,
        ]);
        return $status;
    }
}
