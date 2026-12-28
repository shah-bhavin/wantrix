<?php

namespace App\Jobs;

use App\Models\BotSession;
use App\Services\Bot\BotFlowEngine;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Continues a chatbot after its "Wait" step. */
class ResumeBotFlowJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $sessionId, public string $nodeId) {}

    public function handle(BotFlowEngine $engine): void
    {
        VendorContext::run($this->vendorId, function () use ($engine) {
            $session = BotSession::find($this->sessionId);
            // Only continue if the customer is still waiting at this exact step (they may have started another chatbot meanwhile).
            if ($session && $session->status === 'delayed' && $session->current_node === $this->nodeId) {
                $engine->resume($session);
            }
        });
    }
}
