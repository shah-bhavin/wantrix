<?php

namespace App\Http\Controllers;

use App\Actions\Contacts\CreateContactAction;
use App\Actions\Contacts\ImportContactsAction;
use App\Actions\Conversations\StartConversationAction;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\WhatsappAccount;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $query = Contact::with('tags');
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('wa_id', 'like', '%'.preg_replace('/\D+/', '', $search).'%')->orWhere('email', 'like', "%{$search}%"));
        }
        if ($tag = $request->query('tag')) {
            $query->whereHas('tags', fn ($w) => $w->where('tags.id', $tag));
        }
        return view('vendor.contacts.index', [
            'contacts' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'tags' => Tag::orderBy('name')->get(), 'accounts' => WhatsappAccount::all(),
        ]);
    }

    public function store(Request $request, CreateContactAction $create)
    {
        $data = $request->validate(['phone' => 'required|string|max:32', 'name' => 'nullable|string|max:120', 'email' => 'nullable|email', 'tags' => 'nullable|string']);
        $contact = $create->execute($request->user()->vendor, $data['phone'], $data['name'] ?? null, $data['email'] ?? null, $data['tags'] ?? null);
        return redirect()->route('contacts.show', $contact)->with('status', 'Contact saved.');
    }

    public function show(Contact $contact)
    {
        return view('vendor.contacts.show', [
            'contact' => $contact->load('tags'), 'conversations' => $contact->conversations()->with('account')->get(), 'accounts' => WhatsappAccount::all(),
        ]);
    }

    public function update(Request $request, Contact $contact)
    {
        $data = $request->validate(['name' => 'nullable|string|max:120', 'email' => 'nullable|email', 'notes' => 'nullable|string|max:5000', 'tags' => 'nullable|string',
            'cf_keys' => 'nullable|array', 'cf_values' => 'nullable|array']);

        $custom = [];
        foreach ($data['cf_keys'] ?? [] as $i => $key) {
            if (trim($key) !== '') {
                $custom[trim($key)] = $data['cf_values'][$i] ?? '';
            }
        }
        $contact->update(['name' => $data['name'] ?? null, 'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null,
            'opted_in' => $request->boolean('opted_in'), 'custom_fields' => $custom ?: null]);
        $contact->syncTagNames(explode(',', (string) ($data['tags'] ?? '')));
        return back()->with('status', 'Saved.');
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();
        return redirect()->route('contacts.index');
    }

    /** "Chat" button: opens (or creates) the conversation with this contact on a chosen number. */
    public function chat(Request $request, Contact $contact, StartConversationAction $start)
    {
        $data = $request->validate(['whatsapp_account_id' => 'required|integer']);
        $account = WhatsappAccount::with('vendor')->findOrFail($data['whatsapp_account_id']);
        return redirect()->route('inbox', $start->execute($account, $contact->wa_id, $contact->name));
    }

    public function import(Request $request, ImportContactsAction $import)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $result = $import->execute($request->user()->vendor, $request->file('file')->getRealPath());
        return back()->with('status', "Import finished: {$result['added']} added or updated, {$result['skipped']} skipped.");
    }

    public function export()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['phone', 'name', 'email', 'tags', 'opted_in']);
            Contact::with('tags')->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $c) {
                    fputcsv($out, [$c->wa_id, $c->name, $c->email, $c->tags->pluck('name')->implode('|'), $c->opted_in ? 1 : 0]);
                }
            });
            fclose($out);
        }, 'contacts.csv', ['Content-Type' => 'text/csv']);
    }
}
