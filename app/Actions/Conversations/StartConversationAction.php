<?php

namespace App\Actions\Conversations;

use App\Actions\Contacts\CreateContactAction;
use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Models\WhatsappAccount;

/**
 * "New chat": opens a chat with any phone number, even if that person never wrote to you.
 * (Chats used to appear only after the customer messaged first. This fixes the "I cannot see my contact's chat" problem.)
 */
class StartConversationAction
{
    public function __construct(protected CreateContactAction $createContact) {}

    public function execute(WhatsappAccount $account, string $phone, ?string $name = null): Conversation
    {
        $contact = $this->createContact->execute($account->vendor, $phone, $name);

        return Conversation::firstOrCreate(
            ['whatsapp_account_id' => $account->id, 'contact_id' => $contact->id],
            ['status' => ConversationStatus::Open, 'last_message_at' => now()]
        );
    }
}
