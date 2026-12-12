<?php

namespace App\Http\Controllers;

use App\Enums\MessageSource;
use App\Enums\ShopifyTopic;
use App\Enums\TemplateStatus;
use App\Models\InboundHook;
use App\Models\IntegrationLog;
use App\Models\ShopifyStore;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Integrations\IntegrationSender;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\Placeholders;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The Integrations page: website webhooks + Shopify stores + their activity log. */
class IntegrationController extends Controller
{
    public function index()
    {
        return view('vendor.integrations.index', [
            'hooks' => InboundHook::with('template', 'account')->latest()->get(),
            'stores' => ShopifyStore::with('account')->latest()->get(),
            'accounts' => WhatsappAccount::all(),
            'templates' => Template::with('account')->where('status', TemplateStatus::Approved->value)->get()
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name.' ('.$t->account->name.')', 'account' => $t->whatsapp_account_id, 'n' => $t->variableCount(), 'body' => $t->bodyText()])->values(),
            'topics' => ShopifyTopic::options(),
            'logs' => IntegrationLog::latest('id')->limit(40)->get(),
        ]);
    }

    // ------------------------------------------------ website webhooks
    public function storeHook(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'whatsapp_account_id' => 'required|integer', 'mode' => 'required|in:template,text',
            'template_id' => 'nullable|integer', 'text_body' => 'nullable|string|max:4096', 'variables' => 'nullable|string',
            'phone_field' => 'required|string|max:80', 'name_field' => 'nullable|string|max:80',
            'country_code' => 'nullable|digits_between:1,4', 'tag' => 'nullable|string|max:60',
        ]);
        $account = WhatsappAccount::findOrFail($data['whatsapp_account_id']);

        $variables = null;
        $template = null;
        if ($data['mode'] === 'template') {
            $template = Template::where('whatsapp_account_id', $account->id)->find($data['template_id'] ?? 0)
                ?? throw ValidationException::withMessages(['template_id' => 'Pick an approved template that belongs to the selected number.']);
            $variables = $this->lines($data['variables'] ?? '');
            if (count($variables) < $template->variableCount()) {
                throw ValidationException::withMessages(['variables' => "This template needs {$template->variableCount()} variable(s), one per line."]);
            }
        } elseif (empty($data['text_body'])) {
            throw ValidationException::withMessages(['text_body' => 'Enter the message text.']);
        }

        $hook = InboundHook::create([
            'name' => $data['name'], 'token' => Str::random(40), 'whatsapp_account_id' => $account->id, 'mode' => $data['mode'],
            'template_id' => $template?->id, 'text_body' => $data['text_body'] ?? null, 'variables' => $variables,
            'phone_field' => $data['phone_field'], 'name_field' => $data['name_field'] ?? null,
            'country_code' => $data['country_code'] ?? null, 'tag' => $data['tag'] ?? null,
        ]);
        Audit::log('hook.created', "hook:{$hook->id}");
        return back()->with('status', 'Webhook created. Copy its URL below and treat it like a password.');
    }

    public function testHook(Request $request, InboundHook $hook, IntegrationSender $sender)
    {
        $data = $request->validate(['phone' => 'required|string']);
        $wa = Phone::normalize($data['phone'], $hook->country_code ?: $request->user()->vendor->default_country_code)
            ?? throw ValidationException::withMessages(['phone' => 'Invalid phone number.']);

        $payload = [$hook->phone_field => $data['phone'], 'name' => 'Test', 'test' => 'true'];
        $vars = array_map(fn ($v) => Placeholders::param((string) $v, $payload), $hook->variables ?? []);
        $text = $hook->mode === 'text' ? Placeholders::fill((string) $hook->text_body, $payload) : null;

        $status = $sender->deliver($hook->account, $wa, 'Test', $hook->mode === 'template' ? $hook->template : null, $vars, $text,
            $hook->tag, MessageSource::Webhook, $hook->id, 'hook.test');
        $detail = IntegrationLog::latest('id')->first()?->detail;
        return back()->with('status', 'Test result: '.$status->label().($detail ? ' - '.$detail : ''));
    }

    public function toggleHook(InboundHook $hook)
    {
        $hook->update(['is_active' => ! $hook->is_active]);
        return back();
    }

    public function destroyHook(InboundHook $hook)
    {
        Audit::log('hook.deleted', "hook:{$hook->id}");
        $hook->delete();
        return back();
    }

    // ------------------------------------------------ Shopify
    public function storeShopify(Request $request)
    {
        $data = $this->validateShopify($request, true);
        $store = ShopifyStore::create($data + ['webhook_key' => (string) Str::uuid(), 'rules' => $this->cleanRules($request->input('rules', '[]'), $data['whatsapp_account_id'])]);
        Audit::log('shopify.connected', "store:{$store->id}");
        return back()->with('status', 'Store added. In Shopify create one webhook per event, pointing to the URL shown below.');
    }

    public function updateShopify(Request $request, ShopifyStore $store)
    {
        $data = $this->validateShopify($request, false);
        if (empty($data['webhook_secret'])) {
            unset($data['webhook_secret']);
        }
        $store->update($data + ['is_active' => $request->boolean('is_active'), 'rules' => $this->cleanRules($request->input('rules', '[]'), $data['whatsapp_account_id'])]);
        return back()->with('status', 'Store updated.');
    }

    public function destroyShopify(ShopifyStore $store)
    {
        Audit::log('shopify.removed', "store:{$store->id}");
        $store->delete();
        return back();
    }

    protected function validateShopify(Request $request, bool $secretRequired): array
    {
        return $request->validate([
            'name' => 'required|string|max:80', 'shop_domain' => ['nullable', 'regex:/^[a-z0-9][a-z0-9\-]*\.myshopify\.com$/i'],
            'webhook_secret' => ($secretRequired ? 'required' : 'nullable').'|string|max:200', 'whatsapp_account_id' => 'required|integer',
            'country_code' => 'nullable|digits_between:1,4',
        ], ['shop_domain.regex' => 'Use the *.myshopify.com address, for example my-store.myshopify.com.']);
    }

    /** Checks the rules the page built and keeps only valid ones. */
    protected function cleanRules(string $json, int $accountId): array
    {
        $input = json_decode($json, true);
        if (! is_array($input)) {
            throw ValidationException::withMessages(['rules' => 'Invalid rules.']);
        }
        $clean = [];
        foreach ($input as $rule) {
            if (! ShopifyTopic::tryFrom($rule['topic'] ?? '')) {
                continue;
            }
            $template = Template::where('whatsapp_account_id', $accountId)->find($rule['template_id'] ?? 0)
                ?? throw ValidationException::withMessages(['rules' => 'Each rule needs an approved template from the selected number.']);
            $clean[] = [
                'topic' => $rule['topic'], 'template_id' => $template->id, 'enabled' => (bool) ($rule['enabled'] ?? true),
                'vars' => $this->lines((string) ($rule['varsText'] ?? '')), 'delay_minutes' => max(0, min(10080, (int) ($rule['delay_minutes'] ?? 0))),
                'require_consent' => (bool) ($rule['require_consent'] ?? false),
            ];
        }
        return $clean;
    }

    protected function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn ($v) => $v !== ''));
    }
}
