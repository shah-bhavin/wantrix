<?php

namespace App\Console\Commands;

use App\Actions\Billing\ExpireSubscriptionsAction;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'wantrix:expire-subscriptions';
    protected $description = 'Close subscriptions whose end date has passed';

    public function handle(ExpireSubscriptionsAction $action): int
    {
        $count = $action->execute();
        $this->info(sprintf('Expired subscriptions: %d', $count));
        return self::SUCCESS;
    }
}
