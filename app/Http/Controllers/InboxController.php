<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\StartConversationAction;
use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageSource;
use App\Enums\MessageType;
use App\Enums\TemplateStatus;
use App\Models\Conversation;
use App\Models\ConversationNote;
use App\Models\Deal;
use App\Models\Message;
use App\Models\Pipeline;
use App\Models\Template;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Services\Ai\ChatbotService;
use App\Services\Whatsapp\CloudApi;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\MessageSender;
use App\Services\Whatsapp\SendBlockedException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InboxController extends Controller
{
    /** The inbox page: chat list on the left, the open chat in the middle, details on the right. */
    // public function index(Request $request, ?Conversation $conversation = null)
    // {
    //     $data = $this->listData($request) + ['active' => null];

    //     if ($conversation?->exists) {
    //         $conversation->load('contact.tags', 'account', 'assignee');
    //         $conversation->update(['unread_count' => 0]);
    //         $this->tellMetaItWasRead($conversation);

    //         $data += [
    //             'active' => $conversation,
    //             'messages' => $conversation->messages()->orderBy('id')->limit(300)->get(),
    //             'notes' => $conversation->notes()->with('user')->get(),
    //             'team' => User::where('vendor_id', $request->user()->vendor_id)->get(['id', 'name']),
    //             'templates' => Template::where('status', TemplateStatus::Approved->value)->where('whatsapp_account_id', $conversation->whatsapp_account_id)->get(),
    //             'pipelines' => Pipeline::with('stages')->get(),
    //         ];
    //     }
    //     return view('vendor.inbox.index', $data);
    // }

    public function index(Request $request, ?Conversation $conversation = null)
    {
        $data = $this->listData($request);

        $data['active'] = null;

        if ($conversation?->exists) {
            $conversation->load('contact.tags', 'account', 'assignee');

            $data['active'] = $conversation;
            $data['messages'] = $conversation->messages()
                ->orderBy('id')
                ->limit(300)
                ->get();

            $data['notes'] = $conversation->notes()->with('user')->get();

            $data['team'] = User::where(
                'vendor_id',
                $request->user()->vendor_id
            )->get(['id', 'name']);

            $data['templates'] = Template::where(
                'status',
                TemplateStatus::Approved->value
            )
                ->where(
                    'whatsapp_account_id',
                    $conversation->whatsapp_account_id
                )
                ->get();

            $data['pipelines'] = Pipeline::with('stages')->get();
        }

        return view('vendor.inbox.index', $data);
    }


    /** Refreshed every few seconds by the page. Returns only the chat list HTML. */
    public function list(Request $request)
    {
        $active = $request->query('active') ? Conversation::find($request->query('active')) : null;
        return view('vendor.inbox._list', $this->listData($request) + ['active' => $active]);
    }

    /**
     * What the chat list shows. The default tab is "All", so no chat can ever be hidden by a filter.
     * Chats are ordered by their latest activity, and chats with no messages yet are included.
     */
    protected function listData(Request $request): array
    {
        $filter = $request->query('filter', 'all');
        $accountId = $request->query('account');
        $search = trim((string) $request->query('q'));

        $query = Conversation::with('contact', 'latestMessage', 'assignee', 'account');
        match ($filter) {
            'active' => $query->whereIn('status', [ConversationStatus::Open->value, ConversationStatus::Pending->value]),
            'unread' => $query->where('unread_count', '>', 0),
            'mine' => $query->where('assigned_to', $request->user()->id)->where('status', '!=', ConversationStatus::Closed->value),
            'unassigned' => $query->whereNull('assigned_to')->where('status', '!=', ConversationStatus::Closed->value),
            'pending' => $query->where('status', ConversationStatus::Pending->value),
            'closed' => $query->where('status', ConversationStatus::Closed->value),
            default => null,
        };
        if ($accountId) {
            $query->where('whatsapp_account_id', $accountId);
        }
        if ($search !== '') {
            $query->whereHas('contact', fn($c) => $c->where('name', 'like', "%{$search}%")->orWhere('wa_id', 'like', '%' . preg_replace('/\D+/', '', $search) . '%'));
        }

        return [
            'conversations' => $query->orderByRaw('COALESCE(last_message_at, created_at) DESC')->limit(100)->get(),
            'filter' => $filter,
            'accountId' => $accountId,
            'search' => $search,
            'accounts' => WhatsappAccount::orderBy('name')->get(['id', 'name', 'display_phone']),
            'counts' => [
                'unread' => Conversation::where('unread_count', '>', 0)->count(),
                'pending' => Conversation::where('status', ConversationStatus::Pending->value)->count(),
            ],
        ];
    }

    /** "New chat": open a chat with any phone number. */
    public function startChat(Request $request, StartConversationAction $start)
    {
        $data = $request->validate(['whatsapp_account_id' => 'required|integer', 'phone' => 'required|string|max:32', 'name' => 'nullable|string|max:120']);
        $account = WhatsappAccount::with('vendor')->findOrFail($data['whatsapp_account_id']);

        $conversation = $start->execute($account, $data['phone'], $data['name'] ?? null);
        return redirect()->route('inbox', $conversation);
    }

    protected function tellMetaItWasRead(Conversation $conversation): void
    {
        $last = $conversation->messages()->where('direction', MessageDirection::In->value)->whereNotNull('wamid')->latest('id')->first();
        if (! $last) {
            return;
        }
        try {
            (new CloudApi($conversation->account))->markRead($last->wamid);   // blue ticks for the customer
        } catch (\Throwable) {
            // Not important enough to stop the page.
        }
    }

    /** New messages since message id ?after= (the page calls this every 4 seconds). */
    public function poll(Request $request, Conversation $conversation)
    {
        $messages = $conversation->messages()->where('id', '>', (int) $request->query('after', 0))->orderBy('id')->get();
        if ($messages->isNotEmpty() && $messages->contains(fn($m) => ! $m->isOutgoing())) {
            $conversation->update(['unread_count' => 0]);
        }
        return response()->json($messages->map(fn($m) => ['id' => $m->id, 'html' => view('vendor.inbox._bubble', ['m' => $m])->render()]));
    }

    public function send(Request $request, Conversation $conversation, MessageSender $sender)
    {
        $request->validate([
            'body' => 'nullable|string|max:4096',
            'template_id' => 'nullable|integer',
            'attachment' => 'nullable|file|max:16384|mimes:jpg,jpeg,png,webp,mp4,3gp,mp3,ogg,aac,amr,m4a,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv',
        ]);
        $conversation->load('contact', 'account.vendor');
        $userId = $request->user()->id;

        try {
            if ($request->filled('template_id')) {
                $template = Template::findOrFail($request->input('template_id'));
                $vars = array_values(array_filter((array) $request->input('vars', []), fn($v) => $v !== null));
                $sender->template($conversation, $template, $vars, MessageSource::User, $userId);
            } elseif ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $mime = (string) $file->getMimeType();
                $type = match (true) {
                    str_starts_with($mime, 'image/') => MessageType::Image,
                    str_starts_with($mime, 'video/') => MessageType::Video,
                    str_starts_with($mime, 'audio/') => MessageType::Audio,
                    default => MessageType::Document,
                };
                // Stored under a random name with an extension WE detect (never the one the user typed).
                $path = $file->storeAs('wa-media/' . $conversation->vendor_id, Str::random(24) . '.' . $file->extension(), 'public');
                $sender->media($conversation, $type, Storage::disk('public')->url($path), $request->input('body'), $file->getClientOriginalName(), MessageSource::User, $userId);
            } elseif (trim((string) $request->input('body')) !== '') {
                $sender->text($conversation, trim($request->input('body')), MessageSource::User, $userId);
            } else {
                return back();
            }
            if (! $conversation->assigned_to) {
                $conversation->update(['assigned_to' => $userId, 'status' => ConversationStatus::Open]);
            }
            return back();
        } catch (SendBlockedException | CloudApiException $e) {
            return back()->withErrors(['send' => $e->getMessage()])->withInput();
        }
    }

    public function aiDraft(Conversation $conversation, ChatbotService $bot)
    {
        $conversation->load('contact', 'account');
        try {
            return response()->json(['draft' => $bot->draft($conversation)]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, Conversation $conversation)
    {
        $data = $request->validate(['status' => 'nullable|in:open,pending,closed', 'assigned_to' => 'nullable|integer|exists:users,id', 'bot_enabled' => 'nullable|boolean']);

        if ($request->has('assigned_to')) {
            $conversation->assigned_to = $request->input('assigned_to') ?: null;
        }
        if ($request->filled('status')) {
            $conversation->status = ConversationStatus::from($data['status']);
        }
        if ($request->has('bot_enabled')) {
            $conversation->bot_enabled = $request->boolean('bot_enabled');
            if ($conversation->bot_enabled) {
                $conversation->bot_replies_count = 0;
            }
        }
        $conversation->save();
        return back();
    }

    public function note(Request $request, Conversation $conversation)
    {
        $data = $request->validate(['body' => 'required|string|max:2000']);
        ConversationNote::create(['conversation_id' => $conversation->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        return back();
    }

    public function createDeal(Request $request, Conversation $conversation)
    {
        $data = $request->validate(['pipeline_id' => 'required|integer', 'title' => 'required|string|max:160', 'value' => 'nullable|numeric|min:0']);
        $pipeline = Pipeline::with('stages')->findOrFail($data['pipeline_id']);
        Deal::create([
            'pipeline_id' => $pipeline->id,
            'stage_id' => $pipeline->stages->first()->id,
            'contact_id' => $conversation->contact_id,
            'conversation_id' => $conversation->id,
            'title' => $data['title'],
            'value' => $data['value'] ?? 0
        ]);
        return back()->with('status', 'Deal added to the pipeline.');
    }

    /** WhatsApp does not tell us WHICH message a customer deleted, so a team member can hide it by hand. */
    public function toggleDeleted(Message $message)
    {
        abort_if($message->isOutgoing(), 422, 'Only customer messages can be hidden.');
        $message->update(['revoked_at' => $message->revoked_at ? null : now()]);
        return back();
    }

    /** Streams a customer's photo/file from Meta. Only logged-in team members can open it. */
    public function media(Message $message)
    {
        $mediaId = $message->payload['id'] ?? null;
        abort_unless($mediaId, 404);
        try {
            [$bytes, $mime] = (new CloudApi($message->conversation->account))->downloadMedia($mediaId);
        } catch (CloudApiException) {
            abort(404);
        }
        return response($bytes, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=3600']);
    }
}
