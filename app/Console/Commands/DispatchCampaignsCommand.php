<?php

namespace App\Console\Commands;

use App\Actions\Campaigns\LaunchCampaignAction;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Support\VendorContext;
use Illuminate\Console\Command;

class DispatchCampaignsCommand extends Command
{
    protected $signature = 'wantrix:dispatch-campaigns';
    protected $description = 'Start scheduled campaigns whose time has come';

    public function handle(LaunchCampaignAction $launch): int
    {
        $due = VendorContext::withoutVendor(fn () => Campaign::where('status', CampaignStatus::Scheduled->value)->where('scheduled_at', '<=', now())->get());

        foreach ($due as $campaign) {
            $queued = VendorContext::run($campaign->vendor_id, fn () => $launch->execute($campaign));
            $this->info("Campaign #{$campaign->id} started for {$queued} contacts.");
        }
        return self::SUCCESS;
    }
}
