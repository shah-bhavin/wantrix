<?php

namespace App\Http\Controllers;

use App\Jobs\FetchMetaLeadJob;
use App\Services\Ads\MetaLeadService;
use Illuminate\Http\Request;

/**
 * Meta -> Wantrix for LEAD FORM ads. In the Meta app: Webhooks, object "Page", field "leadgen".
 * GET  = Meta checks the URL (verify token).     POST = "a new lead arrived" (we then fetch its answers with the Page token).
 */
class MetaLeadWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $token = config('wantrix.meta.leads_verify_token') ?: config('wantrix.meta.verify_token');
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode') ?? '');
        $given = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token') ?? '');

        if ($token && $mode === 'subscribe' && hash_equals($token, $given)) {
            return response((string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? ''), 200)->header('Content-Type', 'text/plain');
        }
        return response('Forbidden', 403);
    }

    public function receive(Request $request, MetaLeadService $leads)
    {
        $secrets = array_values(array_filter(config('wantrix.app_secrets') ?? []));
        $given = (string) $request->header('X-Hub-Signature-256');
        $valid = collect($secrets)->contains(fn ($s) => hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $s), $given));
        if (! $valid && ! (empty($secrets) && config('wantrix.allow_unsigned_webhooks'))) {
            return response('Invalid signature', 403);
        }

        foreach ($leads->leadsInPayload($request->json()->all()) as [$vendorId, $leadgenId, $pageId, $formId, $adId]) {
            FetchMetaLeadJob::dispatch($vendorId, $leadgenId, $pageId, $formId, $adId);
        }
        return response('OK', 200);                        // answer fast; the work happens in the queue
    }
}
