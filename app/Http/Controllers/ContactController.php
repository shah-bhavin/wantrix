<?php

namespace App\Http\Controllers;

use App\Models\Contact;

/**
 * The Contacts screen is now the Livewire component App\Livewire\Contacts\Index
 * (list, search, add, import, edit, tags, bulk actions, chat).
 * Only the CSV download stays here, because a file download needs a normal address.
 */
class ContactController extends Controller
{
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
