<?php

namespace App\Console\Commands;

use App\Enums\MessageStatus;
use App\Models\Message;
use App\Support\VendorContext;
use Illuminate\Console\Command;

class ReconcileMessagesCommand extends Command
{
    protected $signature = 'wantrix:reconcile-messages';
    protected $description = 'Mark messages stuck in "queued" for 10+ minutes as failed, so nobody waits forever';

    public function handle(): int
    {
        $count = VendorContext::withoutVendor(fn () => Message::where('status', MessageStatus::Queued->value)->where('created_at', '<', now()->subMinutes(10))
            ->update(['status' => MessageStatus::Failed->value, 'error' => 'The message could not be sent in time.']));
        $this->info("Stuck messages marked failed: {$count}");
        return self::SUCCESS;
    }
}
