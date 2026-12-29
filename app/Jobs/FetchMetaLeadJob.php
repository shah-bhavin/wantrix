<?php

namespace App\Jobs;

use App\Services\Ads\MetaLeadService;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** A lead-form lead arrived: fetch its answers from Meta and run the rule. */
class FetchMetaLeadJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [30, 180];

    public function __construct(public int $vendorId, public string $leadgenId, public string $pageId, public ?string $formId, public ?string $adId) {}

    public function handle(MetaLeadService $service): void
    {
        VendorContext::run($this->vendorId, fn () => $service->process($this->leadgenId, $this->pageId, $this->formId, $this->adId));
    }
}
