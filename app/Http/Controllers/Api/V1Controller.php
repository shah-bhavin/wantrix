<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\TemplateStatus;
use App\Enums\MessageSource;
use App\Enums\ConversationStatus;
use App\Models\ApiKey;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public REST API (/api/v1). Every query is tenant-scoped and honours the key's number/chat scopes. */
class V1Controller extends Controller
{
    protected function key(Request $r): ApiKey { return $r->attributes->get('api_key'); }

    /** Conversations visible to this key. */
    public static function scopedConversations(ApiKey $key)
    {
        $q = Conversation::with('contact');
        if ($key->allowed_accounts) $q->whereIn('whatsapp_account_id', $key->allowed_accounts);
        if ($key->allowed_chats) $q->whereHas('contact', fn ($c) => $c->whereIn('wa_id', $key->allowed_chats));
        return $q;
    }

    public function contacts(Request $r): JsonResponse
    {
        $key = $this->key($r);
        $q = Contact::query()->with('tags:id,name');
        if ($key->allowed_chats) $q->whereIn('wa_id', $key->allowed_chats);
        if ($s = $r->query('search')) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('wa_id', 'like', "%$s%"));
        return response()->json($q->orderByDesc('id')->paginate(min((int) $r->query('per_page', 50), 100)));
    }

    public function storeContact(Request $r): JsonResponse
    {
        $d = $r->validate(['phone' => 'required|string|max:32', 'name' => 'nullable|string|max:120', 'email' => 'nullable|email',
            'tags' => 'nullable|array', 'custom_fields' => 'nullable|array']);
        $wa = preg_replace('/\D+/', '', $d['phone']);
        abort_if(strlen($wa) < 6, 422, 'Invalid phone number.');
        abort_unless($this->key($r)->canAccessChat($wa), 403, 'API key not authorized for this contact.');

        $c = Contact::updateOrCreate(['wa_id' => $wa], array_filter([
            'name' => $d['name'] ?? null, 'email' => $d['email'] ?? null, 'custom_fields' => $d['custom_fields'] ?? null,
        ], fn ($v) => $v !== null));
        if (! empty($d['tags'])) $c->syncTagNames($d['tags']);
        return response()->json($c->load('tags:id,name'), $c->wasRecentlyCreated ? 201 : 200);
    }

    public function conversations(Request $r): JsonResponse
    {
        $q = self::scopedConversations($this->key($r))->orderByDesc('last_message_at');
        if ($st = $r->query('status')) $q->where('status', $st);
        return response()->json($q->paginate(min((int) $r->query('per_page', 50), 100)));
    }

    public function messages(Request $r, int $conversation): JsonResponse
    {
        $c = self::scopedConversations($this->key($r))->findOrFail($conversation);
        return response()->json($c->messages()->orderByDesc('id')->paginate(min((int) $r->query('per_page', 50), 100))
            ->through(fn (Message $m) => $m->toApi()));
    }

    public function templates(): JsonResponse
    {
        return response()->json(Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name', 'language', 'category', 'components']));
    }

    /** POST /messages  {to, text} or {to, template_id, variables[]} — optional whatsapp_account_id. */
    public function send(Request $r, MessageSender $sender): JsonResponse
    {
        $key = $this->key($r);
        $d = $r->validate(['to' => 'required|string', 'text' => 'required_without:template_id|string|max:4096',
            'template_id' => 'required_without:text|integer', 'variables' => 'nullable|array', 'whatsapp_account_id' => 'nullable|integer']);
        $wa = preg_replace('/\D+/', '', $d['to']);
        abort_unless($key->canAccessChat($wa), 403, 'API key not authorized for this chat.');

        $acct = isset($d['whatsapp_account_id'])
            ? WhatsappAccount::findOrFail($d['whatsapp_account_id'])
            : WhatsappAccount::where('is_active', true)->when($key->allowed_accounts, fn ($q) => $q->whereIn('id', $key->allowed_accounts))->firstOrFail();
        abort_unless($key->canAccessAccount($acct->id), 403, 'API key not authorized for this number.');

        $contact = Contact::firstOrCreate(['wa_id' => $wa]);
        $conv = Conversation::firstOrCreate(['whatsapp_account_id' => $acct->id, 'contact_id' => $contact->id], ['status' => ConversationStatus::Open, 'last_message_at' => now()]);
        $conv->setRelation('contact', $contact)->setRelation('account', $acct);

        try {
            $msg = isset($d['template_id'])
                ? $sender->template($conv, Template::findOrFail($d['template_id']), $d['variables'] ?? [], MessageSource::Api)
                : $sender->text($conv, $d['text'], MessageSource::Api);
        } catch (SendBlockedException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (CloudApiException $e) {
            return response()->json(['error' => $e->getMessage(), 'code' => $e->getCode()], 502);
        }
        return response()->json($msg->toApi(), 201);
    }

    public function react(Request $r, MessageSender $sender, int $message): JsonResponse
    {
        $d = $r->validate(['emoji' => 'required|string|max:8']);
        $m = Message::findOrFail($message);
        $c = self::scopedConversations($this->key($r))->with('account')->findOrFail($m->conversation_id);
        try { $sender->reaction($c, $m, $d['emoji']); }
        catch (SendBlockedException|CloudApiException $e) { return response()->json(['error' => $e->getMessage()], 422); }
        return response()->json(['ok' => true]);
    }
}
