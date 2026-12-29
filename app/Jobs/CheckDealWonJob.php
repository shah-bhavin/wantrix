<?php

namespace App\Jobs;

use App\Models\Deal;
use App\Services\Ads\MetaConversionsService;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** A deal was created or moved. If it reached the "Won" stage, tell Meta about the sale. */
class CheckDealWonJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $vendorId, public int $dealId) {}

    public function handle(MetaConversionsService $capi): void
    {
        VendorContext::run($this->vendorId, function () use ($capi) {
            if ($deal = Deal::find($this->dealId)) {
                $capi->dealChanged($deal);
            }
        });
    }
}
