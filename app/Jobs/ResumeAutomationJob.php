<?php

namespace App\Jobs;

use App\Models\Automation;
use App\Models\Conversation;
use App\Services\Automation\AutomationEngine;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ResumeAutomationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $vendorId, public int $automationId, public int $conversationId, public int $fromStep) {}

    /** Continues an automation after its Wait step. */
    public function handle(AutomationEngine $engine): void
    {
        VendorContext::run($this->vendorId, function () use ($engine) {
            $automation = Automation::find($this->automationId);
            $conversation = Conversation::with("contact", "account")->find($this->conversationId);
            if ($automation && $automation->is_active && $conversation) {
                $engine->run($automation, $conversation, $this->fromStep);
            }
        });
    }
}
