<?php

namespace App\Services\Whatsapp;

use App\Models\WhatsappAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Thin wrapper over the official WhatsApp Business Cloud API (Graph API). */
class CloudApi
{
    public function __construct(protected WhatsappAccount $account) {}

    protected function http(): PendingRequest
    {
        return Http::withToken($this->account->access_token)->acceptJson()->asJson()->timeout(20)
            ->baseUrl('https://graph.facebook.com/'.config('wantrix.graph_version').'/');
    }

    protected function call(string $method, string $path, array $data = []): array
    {
        $r = $method === 'get' ? $this->http()->get($path, $data) : $this->http()->post($path, $data);
        if ($r->failed()) {
            $e = $r->json('error', []);
            $msg = ($e['message'] ?? 'WhatsApp API error').(isset($e['fbtrace_id']) ? ' (trace '.$e['fbtrace_id'].')' : '');
            throw new CloudApiException($msg, (int) ($e['code'] ?? $r->status()), $e['error_data']['details'] ?? null);
        }
        return $r->json() ?? [];
    }

    /** Sends any message payload; returns the wamid. */
    public function send(array $payload): string
    {
        $res = $this->call('post', $this->account->phone_number_id.'/messages',
            ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'] + $payload);
        return $res['messages'][0]['id'] ?? throw new CloudApiException('Meta returned no message id.');
    }

    public static function textPayload(string $to, string $body): array
    {
        return ['to' => $to, 'type' => 'text', 'text' => ['body' => $body, 'preview_url' => true]];
    }

    public static function templatePayload(string $to, string $name, string $lang, array $vars): array
    {
        $tpl = ['name' => $name, 'language' => ['code' => $lang]];
        if ($vars) {
            $tpl['components'] = [['type' => 'body', 'parameters' => array_map(
                fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($vars))]];
        }
        return ['to' => $to, 'type' => 'template', 'template' => $tpl];
    }

    public static function mediaPayload(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null): array
    {
        $media = ['link' => $link];
        if ($caption && $type !== 'audio') $media['caption'] = $caption;
        if ($filename && $type === 'document') $media['filename'] = $filename;
        return ['to' => $to, 'type' => $type, $type => $media];
    }

    public static function reactionPayload(string $to, string $wamid, string $emoji): array
    {
        return ['to' => $to, 'type' => 'reaction', 'reaction' => ['message_id' => $wamid, 'emoji' => $emoji]];
    }

    public function markRead(string $wamid): void
    {
        $this->call('post', $this->account->phone_number_id.'/messages',
            ['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $wamid]);
    }

    /** Validates credentials; returns display phone + verified name. */
    public function profile(): array
    {
        return $this->call('get', $this->account->phone_number_id, ['fields' => 'display_phone_number,verified_name']);
    }

    /** Subscribes our app to this WABA and points its webhooks at our per-number URL. */
    public function subscribeWebhook(string $callbackUri, string $verifyToken): void
    {
        $this->call('post', $this->account->waba_id.'/subscribed_apps', ['override_callback_uri' => $callbackUri, 'verify_token' => $verifyToken]);
    }

    /** Registers the number for Cloud API use (needed after standard Embedded Signup). */
    public function registerNumber(string $pin): void
    {
        $this->call('post', $this->account->phone_number_id.'/register', ['messaging_product' => 'whatsapp', 'pin' => $pin]);
    }

    public function templates(): array
    {
        return $this->call('get', $this->account->waba_id.'/message_templates', ['limit' => 200])['data'] ?? [];
    }

    public function createTemplate(string $name, string $lang, string $category, array $components): array
    {
        return $this->call('post', $this->account->waba_id.'/message_templates',
            ['name' => $name, 'language' => $lang, 'category' => $category, 'components' => $components]);
    }

    /** Fetches inbound media bytes: [content, mime]. */
    public function downloadMedia(string $mediaId): array
    {
        $info = $this->call('get', $mediaId);
        $file = Http::withToken($this->account->access_token)->timeout(30)->get($info['url']);
        if ($file->failed()) throw new CloudApiException('Could not download media.');
        return [$file->body(), $info['mime_type'] ?? 'application/octet-stream'];
    }
}
