<?php

namespace App\Jobs;

use App\Models\AdRule;
use App\Models\Conversation;
use App\Services\Ads\AdRuleEngine;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** The customer message of an ad rule that has a "wait a few seconds first" setting. */
class SendAdReplyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $ruleId, public int $conversationId, public array $vars) {}

    public function handle(AdRuleEngine $engine): void
    {
        VendorContext::run($this->vendorId, function () use ($engine) {
            $rule = AdRule::find($this->ruleId);
            $conversation = Conversation::with('contact', 'account')->find($this->conversationId);
            if ($rule && $conversation) {
                $engine->message($rule, $conversation, $this->vars);
            }
        });
    }
}
