<?php

namespace App\Console\Commands;

use App\Actions\Billing\SendExpiryRemindersAction;
use Illuminate\Console\Command;

class SendExpiryRemindersCommand extends Command
{
    protected $signature = 'wantrix:send-expiry-reminders';
    protected $description = 'Email owners whose plan ends in 3 days or 1 day';

    public function handle(SendExpiryRemindersAction $action): int
    {
        $count = $action->execute();
        $this->info(sprintf('Reminder emails queued: %d', $count));
        return self::SUCCESS;
    }
}
