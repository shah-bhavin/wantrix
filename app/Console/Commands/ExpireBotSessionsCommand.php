<?php

namespace App\Console\Commands;

use App\Enums\MessageSource;
use App\Models\BotSession;
use App\Services\Whatsapp\MessageSender;
use App\Support\VendorContext;
use Illuminate\Console\Command;
use Throwable;

class ExpireBotSessionsCommand extends Command
{
    protected $signature = 'wantrix:expire-bot-sessions';
    protected $description = 'Close chatbot conversations where the customer stopped answering (and send the timeout message if the flow has one)';

    public function handle(MessageSender $sender): int
    {
        $sessions = VendorContext::withoutVendor(fn () => BotSession::where('status', 'waiting')->with('flow')->get());
        $closed = 0;

        foreach ($sessions as $session) {
            $minutes = (int) ($session->flow?->settings['timeout_minutes'] ?? 0);
            $limit = $minutes > 0 ? $minutes : 24 * 60;                      // no timeout set: give up after 24 hours (the WhatsApp window)
            if ($session->updated_at->gt(now()->subMinutes($limit))) {
                continue;
            }

            VendorContext::run($session->vendor_id, function () use ($session, $minutes, $sender) {
                $text = trim((string) ($session->flow?->settings['timeout_text'] ?? ''));
                if ($minutes > 0 && $text !== '') {
                    try {
                        $conversation = $session->conversation()->with('contact', 'account')->first();
                        if ($conversation) {
                            $sender->text($conversation, $text, MessageSource::Bot);
                        }
                    } catch (Throwable) {
                        // window closed or sending blocked: just close the session
                    }
                }
                $session->update(['status' => 'finished', 'current_node' => null]);
            });
            $closed++;
        }

        $this->info("Closed chatbot sessions: {$closed}");
        return self::SUCCESS;
    }
}
