<?php

namespace App\Services\Ads;

use App\Models\AdEvent;
use App\Models\AdReferral;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\MetaAdSetting;
use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Tells Meta what happened AFTER the ad click ("Conversions API for business messaging").
 * Meta uses it to find more people like your real customers, so the same ad budget brings better leads.
 * Every event is linked to the customer's original click with the ctwa_clid that came with their first message.
 */
class MetaConversionsService
{
    /** Events Meta accepts for WhatsApp conversations. */
    public const EVENTS = ['LeadSubmitted' => 'Lead submitted', 'Purchase' => 'Purchase (a sale)', 'ViewContent' => 'Viewed content'];

    protected function graph(): string
    {
        return 'https://graph.facebook.com/'.config('wantrix.graph_version');
    }

    /** Meta keeps one "dataset" per WhatsApp Business Account. This asks Meta for it (and creates it the first time). */
    public function fetchDatasetId(string $token, WhatsappAccount $account): string
    {
        $r = Http::timeout(20)->asForm()->post($this->graph().'/'.$account->waba_id.'/dataset', ['access_token' => $token]);
        if (! $r->successful() || ! $r->json('id')) {
            throw new RuntimeException($r->json('error.message') ?? 'Meta did not return a dataset id.');
        }
        return (string) $r->json('id');
    }

    /** @return array{0: bool, 1: string} [worked, message for the screen] */
    public function send(Conversation $c, string $event, ?float $value = null, ?int $dealId = null): array
    {
        $s = MetaAdSetting::first();
        if (! $s?->capiReady()) {
            return [false, 'Conversions API is not switched on yet (Meta Ads, Connect).'];
        }
        $ref = AdReferral::where('conversation_id', $c->id)->whereNotNull('ctwa_clid')->latest('id')->first();
        if (! $ref) {
            return [false, 'This chat did not come from a Click-to-WhatsApp ad, so Meta cannot connect it to an ad click.'];
        }
        $waba = $c->account->waba_id;
        if (! $waba) {
            return [false, 'This WhatsApp number has no WhatsApp Business Account ID saved.'];
        }
        if ($dealId && AdEvent::where('deal_id', $dealId)->where('status', 'sent')->exists()) {
            return [true, 'Already sent for this deal.'];
        }

        $payload = ['data' => [array_filter([
            'event_name' => $event, 'event_time' => time(), 'action_source' => 'business_messaging', 'messaging_channel' => 'whatsapp',
            'user_data' => ['whatsapp_business_account_id' => $waba, 'ctwa_clid' => $ref->ctwa_clid],
            'custom_data' => $value !== null ? ['currency' => 'INR', 'value' => round($value, 2)] : null,
        ], fn ($v) => $v !== null)]];

        try {
            $r = Http::timeout(20)->withToken($s->capi_token)->post($this->graph().'/'.$s->capi_dataset_id.'/events', $payload);
            $ok = $r->successful() && ! $r->json('error');
            $detail = $ok ? 'Meta received it.' : ($r->json('error.message') ?? 'HTTP '.$r->status());
        } catch (Throwable $e) {
            $ok = false;
            $detail = $e->getMessage();
        }

        AdEvent::create(['conversation_id' => $c->id, 'deal_id' => $dealId, 'event_name' => $event, 'value' => $value, 'status' => $ok ? 'sent' : 'failed', 'detail' => $detail]);
        return [$ok, $ok ? "Sent \"{$event}\" to Meta." : 'Meta said: '.$detail];
    }

    /** A deal changed: if it just reached the "won" stage, that is a sale. */
    public function dealChanged(Deal $deal): void
    {
        $s = MetaAdSetting::first();
        if (! $s?->capiReady() || ! $deal->conversation_id) {
            return;
        }
        $deal->loadMissing('stage');
        if (mb_strtolower(trim((string) $deal->stage?->name)) !== mb_strtolower(trim($s->capi_won_stage))) {
            return;
        }
        if ($c = Conversation::with('account')->find($deal->conversation_id)) {
            $this->send($c, $s->capi_sale_event, (float) $deal->value, $deal->id);
        }
    }
}
