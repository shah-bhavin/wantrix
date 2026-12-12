<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\Vendor;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;

/** Adds one contact. Cleans the phone number, avoids duplicates and respects the plan's contact limit. */
class CreateContactAction
{
    public function execute(Vendor $vendor, string $phone, ?string $name = null, ?string $email = null, ?string $tagsCsv = null, string $source = 'manual'): Contact
    {
        $waId = Phone::normalize($phone, $vendor->default_country_code);
        if (! $waId) {
            throw ValidationException::withMessages(['phone' => 'Enter the phone number with country code, for example 919876543210.']);
        }

        $contact = Contact::where('wa_id', $waId)->first();
        if (! $contact) {
            if (! $vendor->hasRoomFor('contacts')) {
                throw ValidationException::withMessages(['phone' => 'Your plan\'s contact limit ('.number_format($vendor->limit('contacts')).') is reached. Upgrade to add more.']);
            }
            $contact = Contact::create(['vendor_id' => $vendor->id, 'wa_id' => $waId, 'name' => $name, 'email' => $email, 'source' => $source]);
        } elseif ($name && ! $contact->name) {
            $contact->update(['name' => $name]);
        }

        if ($tagsCsv) {
            $contact->tags()->syncWithoutDetaching(
                collect(explode(',', $tagsCsv))->map(fn ($t) => trim($t))->filter()->map(fn ($t) => \App\Models\Tag::firstOrCreate(['name' => $t])->id)->all()
            );
        }
        return $contact;
    }
}
