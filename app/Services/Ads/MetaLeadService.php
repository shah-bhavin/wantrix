<?php

namespace App\Services\Ads;

use App\Actions\Conversations\StartConversationAction;
use App\Enums\AdCustomerAction;
use App\Models\AdLead;
use App\Models\MetaAdSetting;
use App\Models\Tag;
use App\Models\WhatsappAccount;
use App\Support\AdMatcher;
use App\Support\Phone;
use App\Support\VendorContext;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Facebook / Instagram LEAD FORM ads.
 * Meta tells us "a lead arrived" (webhook). We fetch the answers with the Page token, make a contact,
 * and run the matching rule (usually: send an approved template, alert the team, add a deal).
 */
class MetaLeadService
{
    public function __construct(protected AdRuleEngine $rules, protected StartConversationAction $start) {}

    protected function graph(): string
    {
        return 'https://graph.facebook.com/'.config('wantrix.graph_version');
    }

    /** The webhook payload from Meta. Returns the leads to fetch: [[vendor_id, leadgen_id, page_id, form_id, ad_id], ...] */
    public function leadsInPayload(array $payload): array
    {
        $found = [];
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $v = $change['value'] ?? [];
                if (($change['field'] ?? '') !== 'leadgen' || empty($v['leadgen_id']) || empty($v['page_id'])) {
                    continue;
                }
                $setting = VendorContext::withoutVendor(fn () => MetaAdSetting::where('page_id', (string) $v['page_id'])->first());
                if ($setting) {
                    $found[] = [$setting->vendor_id, (string) $v['leadgen_id'], (string) $v['page_id'], $v['form_id'] ?? null, $v['ad_id'] ?? null];
                }
            }
        }
        return $found;
    }

    /** Runs inside VendorContext (the queue job sets it). */
    public function process(string $leadgenId, string $pageId, ?string $formId, ?string $adId): void
    {
        if (AdLead::where('leadgen_id', $leadgenId)->exists()) {
            return;                                                // Meta can send the same lead twice
        }
        $setting = MetaAdSetting::where('page_id', $pageId)->first();
        if (! $setting?->page_token) {
            return;
        }

        $response = Http::timeout(20)->get($this->graph().'/'.$leadgenId, [
            'access_token' => $setting->page_token,
            'fields' => 'field_data,created_time,ad_id,ad_name,adset_name,campaign_name,form_id,platform,is_organic',
        ]);
        if (! $response->successful()) {
            throw new RuntimeException('Meta refused the lead request: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }

        $data = $response->json();
        $parsed = AdMatcher::parseLead($data['field_data'] ?? []);
        $vendor = $setting->vendor;

        $lead = AdLead::create([
            'leadgen_id' => $leadgenId, 'page_id' => $pageId, 'form_id' => $data['form_id'] ?? $formId, 'ad_id' => $data['ad_id'] ?? $adId,
            'ad_name' => $data['ad_name'] ?? null, 'campaign_name' => $data['campaign_name'] ?? null,
            'name' => $parsed['name'], 'phone' => $parsed['phone'], 'email' => $parsed['email'], 'answers' => $parsed['answers'],
        ]);

        // 1) did the person agree to be messaged on WhatsApp?
        if ($setting->consent_field) {
            $answer = strtolower($parsed['answers'][strtolower($setting->consent_field)] ?? '');
            if (! in_array($answer, ['yes', 'true', '1', 'agree', 'i agree', 'ok', 'okay'], true)) {
                $lead->update(['status' => 'skipped', 'detail' => 'The person did not agree to WhatsApp messages in the form.']);
                return;
            }
        }

        // 2) a usable phone number and a number to send from
        $phone = Phone::normalize($parsed['phone'], $vendor->default_country_code);
        $account = $setting->lead_account_id ? WhatsappAccount::find($setting->lead_account_id) : WhatsappAccount::orderBy('id')->first();
        if (! $phone || ! $account) {
            $lead->update(['status' => 'skipped', 'detail' => ! $phone ? 'No valid phone number in the form.' : 'No WhatsApp number is connected.']);
            return;
        }

        // 3) contact + chat
        $conversation = $this->start->execute($account, $phone, $parsed['name']);
        $contact = $conversation->contact;
        $extra = collect($parsed['answers'])->except(['full_name', 'first_name', 'last_name', 'phone_number', 'phone', 'email'])->all();
        $contact->update(array_filter(['email' => $contact->email ?: $parsed['email'], 'source' => 'meta_lead'])
            + ['custom_fields' => array_merge($contact->custom_fields ?? [], $extra)]);
        $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => 'meta-lead'])->id]);
        $lead->update(['contact_id' => $contact->id]);

        // 4) the rule
        $rule = $this->rules->handleLead($lead, $conversation, $contact->created_at->gt(now()->subMinute()));
        $lead->update($this->outcome($rule));
    }

    protected function outcome($rule): array
    {
        if (! $rule) {
            return ['status' => 'skipped', 'detail' => 'No lead-form rule matched. Create one under Meta Ads, Rules.'];
        }
        if ($this->rules->lastError) {
            return ['status' => 'failed', 'detail' => $this->rules->lastError];
        }
        return $rule->customer_action === AdCustomerAction::None
            ? ['status' => 'skipped', 'detail' => 'Rule "'.$rule->name.'" ran (no message to the customer).']
            : ['status' => 'messaged', 'detail' => 'Rule "'.$rule->name.'" ran.'];
    }

    // ---------------------------------------------------------------- connect screen helpers

    /** @return array{0: bool, 1: string} */
    public function testPage(MetaAdSetting $s): array
    {
        $r = Http::timeout(20)->get($this->graph().'/'.$s->page_id, ['access_token' => $s->page_token, 'fields' => 'name']);
        if (! $r->successful()) {
            return [false, 'Meta says: '.($r->json('error.message') ?? 'HTTP '.$r->status())];
        }
        $s->update(['page_name' => $r->json('name')]);
        return [true, 'Connected to the page "'.$r->json('name').'".'];
    }

    /** Asks Meta to send this Page's new leads to our webhook. */
    public function subscribePage(MetaAdSetting $s): array
    {
        $r = Http::timeout(20)->asForm()->post($this->graph().'/'.$s->page_id.'/subscribed_apps', ['subscribed_fields' => 'leadgen', 'access_token' => $s->page_token]);
        if (! $r->successful() || ! $r->json('success')) {
            return [false, 'Meta says: '.($r->json('error.message') ?? 'HTTP '.$r->status())];
        }
        $s->update(['lead_subscribed' => true]);
        return [true, 'Done. New leads from this Page are now sent to Wantrix.'];
    }
}
