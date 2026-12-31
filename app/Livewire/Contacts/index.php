<?php

namespace App\Livewire\Contacts;

use App\Actions\Contacts\CreateContactAction;
use App\Actions\Contacts\ImportContactsAction;
use App\Actions\Conversations\StartConversationAction;
use App\Enums\UserType;
use App\Enums\VendorRole;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\WhatsappAccount;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Contacts as ONE live screen: search and filters update while you type, rows open in a side panel, and
 * add / import / bulk actions happen without leaving the page. (Replaces ContactController + contacts/index + contacts/show.)
 */
#[Layout('layouts.app')]
#[Title('Contacts')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    // ---- list
    #[Url(as: 'q', history: false)]
    public string $search = '';
    #[Url(history: false)]
    public string $tag = '';
    #[Url(history: false)]
    public string $optin = '';            // '' | in | out
    #[Url(history: false)]
    public string $sort = 'new';          // new | name | active

    // ---- selection and bulk actions
    public array $selected = [];
    public string $bulkTag = '';

    // ---- side panel
    #[Url(as: 'c', history: false)]
    public ?int $openId = null;
    public string $cName = '';
    public string $cEmail = '';
    public string $cNotes = '';
    public bool $cOptedIn = true;
    public string $newTag = '';
    public string $fieldKey = '';
    public string $fieldValue = '';
    public string $chatAccount = '';

    // ---- popups
    public bool $showAdd = false;
    public string $addPhone = '';
    public string $addName = '';
    public string $addEmail = '';
    public string $addTags = '';
    public bool $showImport = false;
    public $importFile = null;

    public ?string $notice = null;

    public function mount(?string $contact = null): void
    {
        abort_unless(auth()->user()?->type === UserType::Vendor, 403);

        if ($contact !== null && ctype_digit($contact)) {
            $this->openId = (int) $contact;
        }
        if ($this->openId) {
            $this->loadPanel($this->openId);
        }
    }

    // =========================================================== list

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'tag', 'optin', 'sort'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
        // the panel saves each field as soon as you leave it
        if (in_array($name, ['cName', 'cEmail', 'cNotes', 'cOptedIn'], true) && $this->openId) {
            $this->saveContact();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'tag', 'optin', 'sort');
        $this->resetPage();
    }

    protected function query()
    {
        $query = Contact::with('tags');

        if ($term = trim($this->search)) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
                ->orWhere('wa_id', 'like', '%'.preg_replace('/\D+/', '', $term).'%'));
        }
        if ($this->tag !== '') {
            $query->whereHas('tags', fn ($w) => $w->where('tags.id', (int) $this->tag));
        }
        if ($this->optin === 'in') {
            $query->where('opted_in', true);
        } elseif ($this->optin === 'out') {
            $query->where('opted_in', false);
        }

        return match ($this->sort) {
            'name' => $query->orderByRaw("COALESCE(NULLIF(name, ''), wa_id) ASC"),
            'active' => $query->orderByRaw('last_message_at IS NULL')->orderByDesc('last_message_at'),
            default => $query->orderByDesc('id'),
        };
    }

    // =========================================================== selection and bulk actions

    public function toggleSelectPage(): void
    {
        $ids = $this->query()->paginate(25)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->selected = count(array_diff($ids, $this->selected)) === 0 ? array_values(array_diff($this->selected, $ids)) : array_values(array_unique(array_merge($this->selected, $ids)));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    protected function selectedContacts()
    {
        return Contact::whereIn('id', array_map('intval', $this->selected));
    }

    public function bulkAddTag(): void
    {
        $this->authorizeWrite();
        $name = mb_substr(trim($this->bulkTag), 0, 40);
        if ($name === '' || ! $this->selected) {
            return;
        }
        $tagId = Tag::firstOrCreate(['name' => $name])->id;
        $this->selectedContacts()->get()->each(fn (Contact $c) => $c->tags()->syncWithoutDetaching([$tagId]));
        $this->notice = "Tag \"{$name}\" added to ".count($this->selected).' contact(s).';
        $this->reset('bulkTag');
    }

    public function bulkRemoveTag(): void
    {
        $this->authorizeWrite();
        $tag = Tag::where('name', trim($this->bulkTag))->first();
        if ($tag && $this->selected) {
            $this->selectedContacts()->get()->each(fn (Contact $c) => $c->tags()->detach($tag->id));
            $this->notice = "Tag \"{$tag->name}\" removed from ".count($this->selected).' contact(s).';
        }
        $this->reset('bulkTag');
    }

    public function bulkOptIn(bool $in): void
    {
        $this->authorizeWrite();
        $count = $this->selectedContacts()->update(['opted_in' => $in]);
        $this->notice = $count.' contact(s) marked as '.($in ? 'opted in.' : 'opted out.');
    }

    public function bulkDelete(): void
    {
        $this->authorizeAdmin();
        $count = $this->selectedContacts()->count();
        $this->selectedContacts()->delete();
        $this->selected = [];
        $this->openId = null;
        $this->notice = $count.' contact(s) deleted.';
    }

    // =========================================================== side panel

    public function open(int $id): void
    {
        $this->loadPanel($id);
        $this->openId = $id;
    }

    public function closePanel(): void
    {
        $this->openId = null;
    }

    protected function loadPanel(int $id): void
    {
        $contact = Contact::find($id);
        if (! $contact) {
            $this->openId = null;
            return;
        }
        $this->cName = (string) $contact->name;
        $this->cEmail = (string) $contact->email;
        $this->cNotes = (string) $contact->notes;
        $this->cOptedIn = (bool) $contact->opted_in;
        $this->reset('newTag', 'fieldKey', 'fieldValue');
        $this->chatAccount = (string) (WhatsappAccount::orderBy('id')->value('id') ?? '');
    }

    protected function contact(): Contact
    {
        abort_unless($this->openId, 404);
        return Contact::findOrFail($this->openId);
    }

    public function saveContact(): void
    {
        $contact = $this->contact();
        $this->authorizeWrite();
        $this->validate(['cName' => 'nullable|string|max:120', 'cEmail' => 'nullable|email|max:190', 'cNotes' => 'nullable|string|max:5000']);
        $contact->update(['name' => trim($this->cName) ?: null, 'email' => trim($this->cEmail) ?: null, 'notes' => trim($this->cNotes) ?: null, 'opted_in' => $this->cOptedIn]);
    }

    public function addTag(): void
    {
        $contact = $this->contact();
        $this->authorizeWrite();
        $name = mb_substr(trim($this->newTag), 0, 40);
        if ($name !== '') {
            $contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => $name])->id]);
        }
        $this->reset('newTag');
    }

    public function removeTag(int $tagId): void
    {
        $contact = $this->contact();
        $this->authorizeWrite();
        $contact->tags()->detach($tagId);
    }

    public function addField(): void
    {
        $contact = $this->contact();
        $this->authorizeWrite();
        $key = Str::slug(trim($this->fieldKey), '_');
        if ($key !== '') {
            $contact->update(['custom_fields' => array_merge($contact->custom_fields ?? [], [$key => mb_substr(trim($this->fieldValue), 0, 300)])]);
        }
        $this->reset('fieldKey', 'fieldValue');
    }

    public function removeField(string $key): void
    {
        $contact = $this->contact();
        $this->authorizeWrite();
        $fields = $contact->custom_fields ?? [];
        unset($fields[$key]);
        $contact->update(['custom_fields' => $fields ?: null]);
    }

    public function deleteContact(): void
    {
        $this->authorizeAdmin();
        $this->contact()->delete();
        $this->openId = null;
        $this->notice = 'Contact deleted.';
    }

    /** "Chat": opens (or creates) the conversation on the chosen number, and goes to the inbox without reloading. */
    public function startChat(int $contactId)
    {
        $this->authorizeWrite();
        $contact = Contact::findOrFail($contactId);
        $account = WhatsappAccount::with('vendor')->find((int) $this->chatAccount) ?? WhatsappAccount::with('vendor')->orderBy('id')->first();
        if (! $account) {
            $this->notice = 'Connect a WhatsApp number first (Settings, WhatsApp numbers).';
            return null;
        }
        $conversation = app(StartConversationAction::class)->execute($account, $contact->wa_id, $contact->name);
        $conversation->update(['hidden_at' => null]);                // a chat deleted earlier comes back

        return $this->redirect(route('inbox', $conversation), navigate: true);
    }

    // =========================================================== add and import

    public function addContact(CreateContactAction $create): void
    {
        $this->authorizeWrite();
        $this->validate(['addPhone' => 'required|string|max:32', 'addName' => 'nullable|string|max:120', 'addEmail' => 'nullable|email|max:190', 'addTags' => 'nullable|string|max:300']);

        try {
            $contact = $create->execute(auth()->user()->vendor, $this->addPhone, $this->addName ?: null, $this->addEmail ?: null, $this->addTags ?: null);
        } catch (ValidationException $e) {
            $this->addError('addPhone', $e->validator->errors()->first());
            return;
        }

        $this->reset('showAdd', 'addPhone', 'addName', 'addEmail', 'addTags');
        $this->open($contact->id);
        $this->notice = 'Contact saved.';
    }

    public function importContacts(ImportContactsAction $import): void
    {
        $this->authorizeWrite();
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        try {
            $result = $import->execute(auth()->user()->vendor, $this->importFile->getRealPath());
        } catch (ValidationException $e) {
            $this->addError('importFile', $e->validator->errors()->first());
            return;
        }
        $this->reset('importFile', 'showImport');
        $this->resetPage();
        $this->notice = "Import finished: {$result['added']} added or updated, {$result['skipped']} skipped.";
    }

    // =========================================================== helpers

    /** Livewire actions skip the route middleware, so the rules are checked here again. */
    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->type === UserType::Vendor && $user->role !== VendorRole::Viewer && $user->vendor?->hasAccess(), 403);
    }

    protected function authorizeAdmin(): void
    {
        $this->authorizeWrite();
        abort_unless(auth()->user()->isVendorAdmin(), 403);
    }

    public function render()
    {
        $panel = $this->openId ? Contact::with('tags', 'conversations.account')->find($this->openId) : null;
        if ($this->openId && ! $panel) {
            $this->openId = null;
        }

        return view('livewire.contacts.index', [
            'contacts' => $this->query()->paginate(25),
            'tags' => Tag::orderBy('name')->get(),
            'accounts' => WhatsappAccount::orderBy('name')->get(['id', 'name', 'display_phone']),
            'panel' => $panel,
            'stats' => [
                'total' => Contact::count(), 'in' => Contact::where('opted_in', true)->count(), 'out' => Contact::where('opted_in', false)->count(),
                'week' => Contact::where('created_at', '>=', now()->subDays(7))->count(),
            ],
            'canAdmin' => auth()->user()->isVendorAdmin(),
            'canWrite' => auth()->user()->role !== VendorRole::Viewer,
        ]);
    }
}
