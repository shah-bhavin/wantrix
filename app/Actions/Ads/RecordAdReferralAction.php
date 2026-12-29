<?php

namespace App\Actions\Ads;

use App\Models\AdReferral;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tag;

/**
 * A customer came from a Click-to-WhatsApp ad. Meta adds a "referral" to that first message.
 * We keep it (which ad, headline, image, click id) so the team sees where the chat came from.
 */
class RecordAdReferralAction
{
    public function execute(Conversation $conversation, Contact $contact, Message $message, array $referral): AdReferral
    {
        $ref = AdReferral::create([
            'conversation_id' => $conversation->id, 'contact_id' => $contact->id, 'message_id' => $message->id,
            'source_type' => ($referral['source_type'] ?? 'ad') === 'post' ? 'post' : 'ad',
            'source_id' => isset($referral['source_id']) ? (string) $referral['source_id'] : null,
            'source_url' => $referral['source_url'] ?? null,
            'headline' => $referral['headline'] ?? null,
            'body' => $referral['body'] ?? null,
            'media_type' => $referral['media_type'] ?? null,
            'media_url' => $referral['image_url'] ?? $referral['thumbnail_url'] ?? $referral['video_url'] ?? null,
            'ctwa_clid' => $referral['ctwa_clid'] ?? null,        // Meta leaves this out for WhatsApp Status ads
        ]);

        $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => 'meta-ad'])->id]);
        if (! $contact->source || $contact->source === 'inbound') {
            $contact->update(['source' => 'meta_ad']);
        }
        return $ref;
    }
}
