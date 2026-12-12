<?php

namespace App\Console\Commands;

use App\Models\IntegrationLog;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Support\VendorContext;
use Illuminate\Console\Command;

class PruneLogsCommand extends Command
{
    protected $signature = 'wantrix:prune-logs';
    protected $description = 'Delete old webhook logs so the database does not grow forever';

    public function handle(): int
    {
        VendorContext::withoutVendor(function () {
            WebhookLog::where('created_at', '<', now()->subDays(14))->delete();
            WebhookDelivery::where('created_at', '<', now()->subDays(30))->delete();
            IntegrationLog::where('created_at', '<', now()->subDays(60))->delete();
        });
        $this->info('Old logs removed.');
        return self::SUCCESS;
    }
}
