<?php

namespace App\Services\Links;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\QuickLink;
use App\Models\QuickLinkHit;
use App\Models\Tag;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Counts clicks, scans and the chats a quick link started. */
class QuickLinkTracker
{
    /** Link previews (WhatsApp, Facebook, Google...) open the address too. They are not people, so they are not counted. */
    public function isRobot(?string $userAgent): bool
    {
        return (bool) preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp|telegram|slack|curl|wget/i', (string) $userAgent);
    }

    /** Runs inside VendorContext. */
    public function hit(QuickLink $link, string $source): void
    {
        $source = in_array($source, ['qr', 'widget'], true) ? $source : 'link';
        QuickLinkHit::create(['quick_link_id' => $link->id, 'source' => $source]);
        $link->increment(['qr' => 'scans_count', 'widget' => 'widget_count', 'link' => 'clicks_count'][$source]);
        $link->forceFill(['last_hit_at' => now()])->saveQuietly();
    }

    /** The customer's first message holds "[ref:CODE]": that chat was started by this link. Called for every incoming message. */
    public function track(Conversation $conversation, Contact $contact, Message $message): void
    {
        try {
            if (! $message->body || ! preg_match('/\[ref:([a-z0-9]{5,12})\]/i', $message->body, $m)) {
                return;
            }
            $link = QuickLink::where('code', strtolower($m[1]))->first();
            if (! $link) {
                return;
            }
            // the same person using the same link again (or writing [ref:] twice) is one chat, not two
            if (Message::where('conversation_id', $conversation->id)->where('id', '<', $message->id)->where('body', 'like', '%[ref:'.$link->code.']%')->exists()) {
                return;
            }
            QuickLinkHit::create(['quick_link_id' => $link->id, 'source' => 'chat']);
            $link->increment('chats_count');
            if ($link->tag) {
                $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => $link->tag])->id]);
            }
        } catch (Throwable $e) {
            Log::warning('Quick link tracking failed: '.$e->getMessage());
        }
    }
}
