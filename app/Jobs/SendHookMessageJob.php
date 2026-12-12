<?php

namespace App\Jobs;

use App\Enums\MessageSource;
use App\Models\InboundHook;
use App\Services\Integrations\IntegrationSender;
use App\Support\VendorContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendHookMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $vendorId, public int $hookId, public string $wa, public ?string $name, public array $vars, public ?string $text) {}

    public function handle(IntegrationSender $sender): void
    {
        VendorContext::run($this->vendorId, function () use ($sender) {
            $hook = InboundHook::with("account", "template")->find($this->hookId);
            if (! $hook || ! $hook->is_active) {
                return;
            }
            $sender->deliver($hook->account, $this->wa, $this->name, $hook->mode === "template" ? $hook->template : null,
                $this->vars, $this->text, $hook->tag, MessageSource::Webhook, $hook->id, "hook.call");
        });
    }
}
