<?php

namespace App\Livewire\Links;

use App\Enums\UserType;
use App\Enums\VendorRole;
use App\Models\QuickLink;
use App\Models\QuickLinkHit;
use App\Models\WhatsappAccount;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** QR codes, quick links and the website chat button: create them, copy them, see how many people used them. */
#[Layout('layouts.app')]
#[Title('QR codes & links')]
class Index extends Component
{
    // ---- the open link (side panel)
    public ?int $openId = null;
    public string $tab = 'link';                 // link | widget | stats

    // ---- the form
    public bool $showForm = false;
    public ?int $editId = null;
    public string $name = '';
    public string $accountId = '';
    public string $phone = '';
    public string $message = 'Hi! I would like to know more.';
    public bool $addRef = true;
    public string $tag = '';
    public string $widgetText = 'Chat with us';
    public string $widgetGreeting = '';
    public string $widgetColor = '#25D366';
    public string $widgetPosition = 'right';
    public int $widgetDelay = 3;

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->type === UserType::Vendor && auth()->user()->isVendorAdmin(), 403);
    }

    // =========================================================== form

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $link = QuickLink::findOrFail($id);
        $this->editId = $link->id;
        $this->name = $link->name;
        $this->accountId = (string) $link->whatsapp_account_id;
        $this->phone = (string) $link->phone;
        $this->message = (string) $link->message;
        $this->addRef = $link->add_ref;
        $this->tag = (string) $link->tag;
        $this->widgetText = $link->widget_text;
        $this->widgetGreeting = (string) $link->widget_greeting;
        $this->widgetColor = $link->widget_color;
        $this->widgetPosition = $link->widget_position;
        $this->widgetDelay = (int) $link->widget_delay;
        $this->showForm = true;
    }

    protected function resetForm(): void
    {
        $this->reset('editId', 'name', 'accountId', 'phone', 'tag', 'widgetGreeting');
        $this->message = 'Hi! I would like to know more.';
        $this->addRef = true;
        $this->widgetText = 'Chat with us';
        $this->widgetColor = '#25D366';
        $this->widgetPosition = 'right';
        $this->widgetDelay = 3;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $data = $this->validate([
            'name' => 'required|string|max:120', 'accountId' => 'nullable|integer', 'phone' => ['nullable', 'regex:/^\+?[0-9 ]{7,20}$/'],
            'message' => 'nullable|string|max:500', 'addRef' => 'boolean', 'tag' => 'nullable|string|max:40',
            'widgetText' => 'required|string|max:60', 'widgetGreeting' => 'nullable|string|max:160', 'widgetColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'widgetPosition' => 'required|in:left,right', 'widgetDelay' => 'required|integer|min:0|max:60',
        ], ['phone.regex' => 'Write the number with its country code, for example 919876543210.']);

        $link = $this->editId ? QuickLink::findOrFail($this->editId) : new QuickLink();
        $link->fill([
            'name' => $data['name'], 'whatsapp_account_id' => $data['accountId'] ?: null, 'phone' => trim($data['phone']) ?: null,
            'message' => trim($data['message'] ?? '') ?: null, 'add_ref' => $data['addRef'], 'tag' => trim($data['tag'] ?? '') ?: null,
            'widget_text' => $data['widgetText'], 'widget_greeting' => trim($data['widgetGreeting'] ?? '') ?: null, 'widget_color' => $data['widgetColor'],
            'widget_position' => $data['widgetPosition'], 'widget_delay' => $data['widgetDelay'],
        ]);
        if (! $link->exists) {
            do {
                $code = Str::lower(Str::random(7));
            } while (QuickLink::withoutGlobalScopes()->where('code', $code)->exists());
            $link->code = $code;
        }
        $link->save();

        $this->showForm = false;
        $this->open($link->id);
        $this->notice = 'Saved.';
    }

    // =========================================================== list actions

    public function open(int $id, string $tab = 'link'): void
    {
        $this->openId = QuickLink::findOrFail($id)->id;
        $this->tab = $tab;
    }

    public function closePanel(): void
    {
        $this->openId = null;
    }

    public function toggle(int $id): void
    {
        $this->authorizeAdmin();
        $link = QuickLink::findOrFail($id);
        $link->update(['is_active' => ! $link->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorizeAdmin();
        QuickLink::findOrFail($id)->delete();
        if ($this->openId === $id) {
            $this->openId = null;
        }
        $this->notice = 'Link deleted. Any QR code or button that used it stops working.';
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->type === UserType::Vendor && $user->role !== VendorRole::Viewer && $user->isVendorAdmin() && $user->vendor?->hasAccess(), 403);
    }

    public function render()
    {
        $open = $this->openId ? QuickLink::with('account')->find($this->openId) : null;
        if ($this->openId && ! $open) {
            $this->openId = null;
        }

        $chart = collect();
        if ($open && $this->tab === 'stats') {
            $hits = QuickLinkHit::where('quick_link_id', $open->id)->where('created_at', '>=', now()->subDays(13)->startOfDay())->get(['source', 'created_at'])
                ->groupBy(fn ($h) => $h->created_at->format('Y-m-d'));
            $chart = collect(range(13, 0))->map(fn ($i) => [
                'day' => now()->subDays($i)->format('d M'), 'n' => ($hits[now()->subDays($i)->format('Y-m-d')] ?? collect())->count(),
            ]);
        }

        return view('livewire.links.index', [
            'links' => QuickLink::with('account')->latest('id')->get(),
            'accounts' => WhatsappAccount::orderBy('name')->get(['id', 'name', 'display_phone']),
            'open' => $open,
            'chart' => $chart,
            'chartMax' => max(1, (int) $chart->max('n')),
        ]);
    }
}
