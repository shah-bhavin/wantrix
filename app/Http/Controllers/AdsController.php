<?php

namespace App\Http\Controllers;

use App\Models\AdEvent;
use App\Models\AdLead;
use App\Models\AdReferral;
use App\Models\Deal;
use App\Models\MetaAdSetting;
use App\Models\WhatsappAccount;
use App\Services\Ads\MetaConversionsService;
use App\Services\Ads\MetaLeadService;
use Illuminate\Http\Request;
use Throwable;

/** Meta Ads: the results page, and the Connect page (lead forms, Conversions API, link maker). */
class AdsController extends Controller
{
    // ------------------------------------------------------------------ results
    public function dashboard(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $since = now()->subDays($days)->startOfDay();
        $wonStage = mb_strtolower(trim((string) (MetaAdSetting::first()->capi_won_stage ?? 'Won')));

        $refs = AdReferral::where('created_at', '>=', $since)->get(['id', 'conversation_id', 'contact_id', 'source_id', 'headline', 'media_url', 'created_at']);
        $deals = $refs->isEmpty() ? collect() : Deal::with('stage')->whereIn('conversation_id', $refs->pluck('conversation_id')->unique())->get();
        $isWon = fn ($d) => mb_strtolower(trim((string) $d->stage?->name)) === $wonStage;

        // one row per ad
        $ads = $refs->groupBy(fn ($r) => $r->source_id ?: 'unknown')->map(function ($group, $adId) use ($deals, $isWon) {
            $conversationIds = $group->pluck('conversation_id')->unique();
            $adDeals = $deals->whereIn('conversation_id', $conversationIds);
            return (object) [
                'ad_id' => $adId, 'headline' => $group->last()->headline, 'media_url' => $group->last()->media_url,
                'chats' => $group->count(), 'people' => $group->pluck('contact_id')->unique()->count(),
                'deals' => $adDeals->count(), 'won' => $adDeals->filter($isWon)->count(), 'revenue' => $adDeals->filter($isWon)->sum('value'),
            ];
        })->sortByDesc('chats')->values();

        // chats per day
        $perDay = $refs->groupBy(fn ($r) => $r->created_at->format('Y-m-d'))->map->count();
        $chart = collect(range(min($days, 30) - 1, 0))->map(fn ($i) => ['day' => now()->subDays($i)->format('d M'), 'n' => $perDay[now()->subDays($i)->format('Y-m-d')] ?? 0]);

        $leadsQuery = AdLead::where('created_at', '>=', $since);

        return view('vendor.ads.dashboard', [
            'days' => $days, 'ads' => $ads, 'chart' => $chart, 'chartMax' => max(1, $chart->max('n')),
            'kpi' => [
                'chats' => $refs->count(), 'people' => $refs->pluck('contact_id')->unique()->count(), 'leads' => (clone $leadsQuery)->count(),
                'leads_messaged' => (clone $leadsQuery)->where('status', 'messaged')->count(), 'deals' => $deals->count(),
                'won' => $deals->filter($isWon)->count(), 'revenue' => $deals->filter($isWon)->sum('value'),
            ],
            'recentLeads' => AdLead::latest('id')->limit(15)->get(),
            'events' => AdEvent::latest('id')->limit(8)->get(),
        ]);
    }

    // ------------------------------------------------------------------ connect
    public function connect()
    {
        return view('vendor.ads.connect', [
            'setting' => MetaAdSetting::firstOrNew([]),
            'accounts' => WhatsappAccount::orderBy('name')->get(['id', 'name', 'display_phone', 'waba_id']),
            'webhookUrl' => url('/api/webhooks/meta-leads'),
            'verifyToken' => config('wantrix.meta.leads_verify_token') ?: config('wantrix.meta.verify_token'),
            'events' => MetaConversionsService::EVENTS,
        ]);
    }

    public function savePage(Request $request)
    {
        $d = $request->validate([
            'page_id' => ['required', 'regex:/^\d{5,25}$/'], 'page_token' => 'nullable|string|max:1000', 'consent_field' => 'nullable|string|max:80', 'lead_account_id' => 'nullable|integer',
        ], ['page_id.regex' => 'The Page ID is a number, for example 105234567890123.']);

        $s = MetaAdSetting::firstOrNew([]);
        $s->fill(['page_id' => $d['page_id'], 'consent_field' => trim((string) ($d['consent_field'] ?? '')) ?: null, 'lead_account_id' => $d['lead_account_id'] ?? null]);
        if (! empty($d['page_token'])) {
            $s->page_token = trim($d['page_token']);        // a blank box keeps the saved token
            $s->lead_subscribed = false;
        }
        $s->save();
        return back()->with('status', 'Page saved. Now press "Test connection", then "Send new leads to Wantrix".');
    }

    public function testPage(MetaLeadService $leads)
    {
        $s = MetaAdSetting::first();
        if (! $s?->page_id || ! $s->page_token) {
            return back()->with('error', 'Save the Page ID and Page access token first.');
        }
        [$ok, $message] = $leads->testPage($s);
        return back()->with($ok ? 'status' : 'error', $message);
    }

    public function subscribePage(MetaLeadService $leads)
    {
        $s = MetaAdSetting::first();
        if (! $s?->page_id || ! $s->page_token) {
            return back()->with('error', 'Save the Page ID and Page access token first.');
        }
        [$ok, $message] = $leads->subscribePage($s);
        return back()->with($ok ? 'status' : 'error', $message);
    }

    public function saveCapi(Request $request)
    {
        $d = $request->validate([
            'capi_dataset_id' => ['nullable', 'regex:/^\d{5,25}$/'], 'capi_token' => 'nullable|string|max:1000', 'capi_won_stage' => 'required|string|max:60',
            'capi_sale_event' => 'required|in:Purchase,LeadSubmitted,ViewContent',
        ]);
        $s = MetaAdSetting::firstOrNew([]);
        $s->fill(['capi_enabled' => $request->boolean('capi_enabled'), 'capi_dataset_id' => $d['capi_dataset_id'] ?? null,
            'capi_won_stage' => trim($d['capi_won_stage']), 'capi_sale_event' => $d['capi_sale_event']]);
        if (! empty($d['capi_token'])) {
            $s->capi_token = trim($d['capi_token']);
        }
        $s->save();
        return back()->with('status', 'Conversions API settings saved.');
    }

    /** Meta creates the dataset for your WhatsApp Business Account the first time it is asked, and returns it later. */
    public function fetchDataset(MetaConversionsService $capi)
    {
        $s = MetaAdSetting::first();
        $account = WhatsappAccount::whereNotNull('waba_id')->orderBy('id')->first();
        if (! $s?->capi_token || ! $account) {
            return back()->with('error', 'Save the access token first, and connect a WhatsApp number that has a WhatsApp Business Account ID.');
        }
        try {
            $s->update(['capi_dataset_id' => $capi->fetchDatasetId($s->capi_token, $account)]);
        } catch (Throwable $e) {
            return back()->with('error', 'Meta says: '.$e->getMessage());
        }
        return back()->with('status', 'Dataset ID saved.');
    }
}
