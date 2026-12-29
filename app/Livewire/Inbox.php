<?php

namespace App\Livewire;

use App\Actions\Conversations\StartConversationAction;
use App\Enums\ConversationStatus;
use App\Enums\MessageSource;
use App\Enums\MessageType;
use App\Enums\TemplateStatus;
use App\Enums\UserType;
use App\Enums\VendorRole;
use App\Models\AdReferral;
use App\Models\Conversation;
use App\Models\ConversationNote;
use App\Models\Deal;
use App\Models\MetaAdSetting;
use App\Models\Pipeline;
use App\Models\Template;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Services\Ads\MetaConversionsService;
use App\Services\Ai\ChatbotService;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * The whole inbox as ONE live screen. Choosing a chat, sending, notes, assigning... nothing reloads the page.
 * (It replaces InboxController@index. The other InboxController methods, such as media(), are still used.)
 */
#[Layout('layouts.app')]
#[Title('Inbox')]
class Inbox extends Component
{
    use WithFileUploads;

    // ---- the chat list
    public string $filter = 'all';
    public string $search = '';
    public string $accountId = '';

    // ---- the open chat (locked: the browser cannot change it, only open() can)
    #[Locked]
    public ?int $activeId = null;

    // ---- composer
    public string $body = '';
    public $attachment = null;
    public string $templateId = '';
    public array $templateVars = [];
    public bool $showTemplate = false;
    public ?string $notice = null;

    // ---- side panel
    public string $noteBody = '';
    public string $dealPipeline = '';
    public string $dealTitle = '';
    public string $dealValue = '';

    // ---- tell Meta about this customer (Conversions API)
    public string $adEvent = 'LeadSubmitted';
    public string $adEventValue = '';

    // ---- "New chat" popup
    public bool $showNewChat = false;
    public string $newAccountId = '';
    public string $newPhone = '';
    public string $newName = '';

    public function mount(?string $conversation = null): void
    {
        abort_unless(auth()->user()?->type === UserType::Vendor, 403);

        $this->filter = (string) request()->query('filter', 'all');
        $this->search = trim((string) request()->query('q', ''));
        $this->accountId = (string) request()->query('account', '');

        if ($conversation !== null && ctype_digit($conversation)) {
            $this->select((int) $conversation, false);
        }
    }

    // =========================================================== choosing a chat

    public function open(int $id): void
    {
        $this->select($id, true);
    }

    public function back(): void
    {
        $this->activeId = null;
        $this->dispatch('chat-url', url: $this->listUrl());
    }

    protected function select(int $id, bool $pushUrl): void
    {
        $conversation = Conversation::find($id);                 // the business filter means other businesses' chats are never found
        abort_if(! $conversation, 404);

        $this->activeId = $conversation->id;
        $this->reset('body', 'attachment', 'templateId', 'templateVars', 'noteBody', 'dealTitle', 'dealValue', 'notice');
        $this->showTemplate = ! $conversation->windowOpen();     // outside the 24-hour window only a template can be sent

        if ($pushUrl) {
            $this->dispatch('chat-url', url: $this->listUrl($conversation->id));
        }
    }

    protected function listUrl(?int $id = null): string
    {
        $query = http_build_query(array_filter(['filter' => $this->filter === 'all' ? null : $this->filter, 'q' => $this->search, 'account' => $this->accountId]));
        return '/inbox'.($id ? '/'.$id : '').($query ? '?'.$query : '');
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'unread', 'mine', 'unassigned', 'pending', 'active', 'closed'], true) ? $filter : 'all';
    }

    // =========================================================== sending

    public function sendMessage(MessageSender $sender): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->notice = null;

        if (trim($this->body) === '' && ! $this->attachment) {
            return;
        }

        try {
            if ($this->attachment) {
                $this->validate([
                    'attachment' => 'file|max:16384|mimes:jpg,jpeg,png,webp,mp4,3gp,mp3,ogg,aac,amr,m4a,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv',
                    'body' => 'nullable|string|max:1024',
                ]);
                $file = $this->attachment;
                $mime = (string) $file->getMimeType();
                $type = match (true) {
                    str_starts_with($mime, 'image/') => MessageType::Image, str_starts_with($mime, 'video/') => MessageType::Video,
                    str_starts_with($mime, 'audio/') => MessageType::Audio, default => MessageType::Document,
                };
                // Stored under a random name with an extension WE detect (never the one the user typed).
                $path = $file->storeAs('wa-media/'.$conversation->vendor_id, Str::random(24).'.'.$file->extension(), 'public');
                $sender->media($conversation, $type, Storage::disk('public')->url($path), trim($this->body) ?: null, $file->getClientOriginalName(), MessageSource::User, auth()->id());
            } else {
                $this->validate(['body' => 'string|max:4096']);
                $sender->text($conversation, trim($this->body), MessageSource::User, auth()->id());
            }
        } catch (SendBlockedException|CloudApiException $e) {
            $this->notice = $e->getMessage();
            return;
        }

        $this->afterSend($conversation);
        $this->reset('body', 'attachment');
    }

    public function sendTemplate(MessageSender $sender): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->notice = null;

        $template = Template::where('status', TemplateStatus::Approved->value)->find((int) $this->templateId);
        if (! $template) {
            $this->notice = 'Choose an approved template first.';
            return;
        }
        $values = array_map(fn ($v) => trim((string) $v), array_slice($this->templateVars, 0, $template->variableCount()));
        if (count(array_filter($values, fn ($v) => $v !== '')) < $template->variableCount()) {
            $this->notice = 'Please fill in every variable of the template.';
            return;
        }

        try {
            $sender->template($conversation, $template, $values, MessageSource::User, auth()->id());
        } catch (SendBlockedException|CloudApiException $e) {
            $this->notice = $e->getMessage();
            return;
        }

        $this->afterSend($conversation);
        $this->reset('templateId', 'templateVars');
        $this->showTemplate = false;
    }

    /** "AI draft": puts a suggested reply into the box. Nothing is sent. */
    public function aiDraft(ChatbotService $bot): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->notice = null;
        try {
            $this->body = $bot->draft($conversation->load('contact', 'account'));
        } catch (Throwable $e) {
            $this->notice = $e->getMessage();
        }
    }

    protected function afterSend(Conversation $conversation): void
    {
        if (! $conversation->assigned_to) {                      // the first person who answers owns the chat
            $conversation->update(['assigned_to' => auth()->id(), 'status' => ConversationStatus::Open]);
        }
        $this->dispatch('message-sent');
    }

    // =========================================================== chat details

    public function assign(string $userId): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $user = $userId !== '' ? User::where('vendor_id', auth()->user()->vendor_id)->find((int) $userId) : null;
        $conversation->update(['assigned_to' => $user?->id]);
    }

    public function setStatus(string $status): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        if ($value = ConversationStatus::tryFrom($status)) {
            $conversation->update(['status' => $value]);
        }
    }

    public function toggleBot(): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $enable = ! $conversation->bot_enabled;
        $conversation->update(['bot_enabled' => $enable] + ($enable ? ['bot_replies_count' => 0] : []));
    }

    public function addNote(): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->validate(['noteBody' => 'required|string|max:2000']);
        ConversationNote::create(['conversation_id' => $conversation->id, 'user_id' => auth()->id(), 'body' => $this->noteBody]);
        $this->reset('noteBody');
    }

    public function createDeal(): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->validate(['dealPipeline' => 'required', 'dealTitle' => 'required|string|max:160', 'dealValue' => 'nullable|numeric|min:0']);
        $pipeline = Pipeline::with('stages')->findOrFail((int) $this->dealPipeline);
        Deal::create(['pipeline_id' => $pipeline->id, 'stage_id' => $pipeline->stages->first()->id, 'contact_id' => $conversation->contact_id,
            'conversation_id' => $conversation->id, 'title' => $this->dealTitle, 'value' => $this->dealValue ?: 0]);
        $this->reset('dealTitle', 'dealValue');
        $this->notice = 'Deal added to the pipeline.';
    }

    // =========================================================== Meta Ads

    /** The customer came from a Click-to-WhatsApp ad and now became a lead or a buyer: tell Meta. */
    public function sendAdEvent(MetaConversionsService $capi): void
    {
        $conversation = $this->chat();
        $this->authorizeWrite();
        $this->validate(['adEvent' => 'required|in:LeadSubmitted,Purchase,ViewContent', 'adEventValue' => 'nullable|numeric|min:0']);

        $value = $this->adEvent === 'Purchase' && $this->adEventValue !== '' ? (float) $this->adEventValue : null;
        [, $message] = $capi->send($conversation->load('account'), $this->adEvent, $value);
        $this->notice = $message;
        $this->reset('adEventValue');
    }

    // =========================================================== new chat

    public function startChat(StartConversationAction $start): void
    {
        $this->authorizeWrite();
        $this->validate(['newAccountId' => 'required', 'newPhone' => 'required|string|max:32', 'newName' => 'nullable|string|max:120']);

        $account = WhatsappAccount::with('vendor')->findOrFail((int) $this->newAccountId);
        try {
            $conversation = $start->execute($account, $this->newPhone, $this->newName ?: null);
        } catch (ValidationException $e) {
            $this->addError('newPhone', $e->validator->errors()->first());
            return;
        }

        $this->reset('showNewChat', 'newPhone', 'newName');
        $this->select($conversation->id, true);
    }

    // =========================================================== helpers

    protected function chat(): Conversation
    {
        abort_unless($this->activeId, 404);
        return Conversation::findOrFail($this->activeId);
    }

    /** Livewire actions skip the route middleware, so the rules are checked here again. */
    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->type === UserType::Vendor && $user->role !== VendorRole::Viewer && $user->vendor?->hasAccess(), 403);
    }

    protected function listQuery()
    {
        $query = Conversation::with('contact', 'latestMessage', 'assignee', 'account');

        match ($this->filter) {
            'active' => $query->whereIn('status', [ConversationStatus::Open->value, ConversationStatus::Pending->value]),
            'unread' => $query->where('unread_count', '>', 0),
            'mine' => $query->where('assigned_to', auth()->id())->where('status', '!=', ConversationStatus::Closed->value),
            'unassigned' => $query->whereNull('assigned_to')->where('status', '!=', ConversationStatus::Closed->value),
            'pending' => $query->where('status', ConversationStatus::Pending->value),
            'closed' => $query->where('status', ConversationStatus::Closed->value),
            default => null,
        };
        if ($this->accountId !== '') {
            $query->where('whatsapp_account_id', (int) $this->accountId);
        }
        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->whereHas('contact', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('wa_id', 'like', '%'.preg_replace('/\D+/', '', $term).'%'));
        }
        return $query->orderByRaw('COALESCE(last_message_at, created_at) DESC');
    }

    public function render()
    {
        $active = $this->activeId ? Conversation::with('contact.tags', 'account', 'assignee')->find($this->activeId) : null;
        if ($this->activeId && ! $active) {
            $this->activeId = null;
        }

        $conversations = $this->listQuery()->limit(100)->get();

        $data = [
            'conversations' => $conversations,
            'adChats' => AdReferral::whereIn('conversation_id', $conversations->pluck('id'))->pluck('conversation_id')->flip()->all(),
            'accounts' => WhatsappAccount::orderBy('name')->get(['id', 'name', 'display_phone']),
            'counts' => [
                'unread' => Conversation::where('unread_count', '>', 0)->count(),
                'pending' => Conversation::where('status', ConversationStatus::Pending->value)->count(),
            ],
            'active' => $active,
        ];

        if ($active) {
            if ($active->unread_count > 0) {                       // you are looking at it, so it is read
                $active->update(['unread_count' => 0]);
            }
            $templates = Template::where('status', TemplateStatus::Approved->value)->where('whatsapp_account_id', $active->whatsapp_account_id)->get();
            $data += [
                'ad' => AdReferral::where('conversation_id', $active->id)->latest('id')->first(),
                'capiReady' => (bool) MetaAdSetting::first()?->capiReady(),
                'messages' => $active->messages()->orderBy('id')->limit(300)->get(),
                'notes' => $active->notes()->with('user')->get(),
                'team' => User::where('vendor_id', auth()->user()->vendor_id)->get(['id', 'name']),
                'templates' => $templates,
                'selectedTemplate' => $templates->firstWhere('id', (int) $this->templateId),
                'pipelines' => Pipeline::with('stages')->get(),
            ];
        }

        return view('livewire.inbox', $data);
    }
}
