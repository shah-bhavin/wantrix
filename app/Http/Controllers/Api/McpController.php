<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\TemplateStatus;
use App\Enums\MessageSource;
use App\Models\ApiKey;
use App\Models\Contact;
use App\Models\Message;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Models\Conversation;
use App\Services\Whatsapp\MessageSender;
use Illuminate\Http\Request;
use Throwable;

/**
 * Minimal stateless MCP (Model Context Protocol) server over Streamable HTTP: POST /api/mcp
 * Read tools by default; the send tool mounts only when MCP_READONLY=false AND the key is not a viewer.
 */
class McpController extends Controller
{
    public function handle(Request $r, MessageSender $sender)
    {
        abort_unless(config('wantrix.mcp.enabled'), 404);
        $key = $r->attributes->get('api_key');
        $rpc = $r->json()->all();
        $id = $rpc['id'] ?? null;
        $method = $rpc['method'] ?? '';

        if ($id === null) return response('', 202); // notifications

        $ok = fn ($result) => response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
        $err = fn ($code, $msg) => response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $msg]]);

        return match ($method) {
            'initialize' => $ok(['protocolVersion' => '2025-03-26', 'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'wantrix', 'version' => '1.0.0']]),
            'ping' => $ok((object) []),
            'tools/list' => $ok(['tools' => $this->tools($key)]),
            'tools/call' => $this->call($rpc['params'] ?? [], $key, $sender, $ok, $err),
            default => $err(-32601, 'Method not found'),
        };
    }

    protected function writable(ApiKey $key): bool
    {
        return ! config('wantrix.mcp.readonly') && $key->canWrite();
    }

    protected function tools(ApiKey $key): array
    {
        $t = [
            ['name' => 'list_conversations', 'description' => 'List recent WhatsApp conversations (optionally by status: open, pending, closed).',
                'inputSchema' => ['type' => 'object', 'properties' => ['status' => ['type' => 'string'], 'limit' => ['type' => 'integer']]]],
            ['name' => 'get_messages', 'description' => 'Get the latest messages of a conversation.',
                'inputSchema' => ['type' => 'object', 'properties' => ['conversation_id' => ['type' => 'integer'], 'limit' => ['type' => 'integer']], 'required' => ['conversation_id']]],
            ['name' => 'search_contacts', 'description' => 'Search contacts by name or phone number.',
                'inputSchema' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string']], 'required' => ['query']]],
            ['name' => 'list_templates', 'description' => 'List approved WhatsApp message templates.', 'inputSchema' => ['type' => 'object', 'properties' => (object) []]],
        ];
        if ($this->writable($key)) {
            $t[] = ['name' => 'send_message', 'description' => 'Send a free-form text message (only works inside the 24h reply window).',
                'inputSchema' => ['type' => 'object', 'properties' => ['conversation_id' => ['type' => 'integer'], 'text' => ['type' => 'string']], 'required' => ['conversation_id', 'text']]];
        }
        return $t;
    }

    protected function call(array $p, ApiKey $key, MessageSender $sender, \Closure $ok, \Closure $err)
    {
        $a = $p['arguments'] ?? [];
        try {
            $data = match ($p['name'] ?? '') {
                'list_conversations' => V1Controller::scopedConversations($key)->when($a['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                    ->orderByDesc('last_message_at')->limit(min((int) ($a['limit'] ?? 20), 50))->get()
                    ->map(fn ($c) => ['id' => $c->id, 'contact' => $c->contact->label(), 'phone' => $c->contact->wa_id, 'status' => $c->status, 'last_message_at' => $c->last_message_at?->toIso8601String()]),
                'get_messages' => V1Controller::scopedConversations($key)->findOrFail($a['conversation_id'] ?? 0)->messages()
                    ->orderByDesc('id')->limit(min((int) ($a['limit'] ?? 20), 100))->get()->reverse()->values()->map(fn (Message $m) => $m->toApi()),
                'search_contacts' => Contact::where(fn ($w) => $w->where('name', 'like', '%'.($a['query'] ?? '').'%')->orWhere('wa_id', 'like', '%'.($a['query'] ?? '').'%'))
                    ->when($key->allowed_chats, fn ($q) => $q->whereIn('wa_id', $key->allowed_chats))->limit(20)->get(['id', 'wa_id', 'name', 'email']),
                'list_templates' => Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name', 'language', 'category']),
                'send_message' => $this->send($a, $key, $sender),
                default => throw new \InvalidArgumentException('Unknown tool'),
            };
            return $ok(['content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]]]);
        } catch (Throwable $e) {
            return $ok(['isError' => true, 'content' => [['type' => 'text', 'text' => $e->getMessage()]]]);
        }
    }

    protected function send(array $a, ApiKey $key, MessageSender $sender): array
    {
        if (! $this->writable($key)) throw new \RuntimeException('Write tools are disabled.');
        $c = V1Controller::scopedConversations($key)->with('account')->findOrFail($a['conversation_id'] ?? 0);
        return $sender->text($c, (string) ($a['text'] ?? ''), MessageSource::Api)->toApi();
    }
}
