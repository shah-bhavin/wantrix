<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class Contact extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['custom_fields' => 'array', 'opted_in' => 'boolean', 'last_message_at' => 'datetime'];

    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class, 'contact_tag'); }
    public function conversations(): HasMany { return $this->hasMany(Conversation::class); }

    /** Name if we know it, otherwise the phone number. This is what chat lists show. */
    public function label(): string { return $this->name ?: '+'.$this->wa_id; }

    public function syncTagNames(array $names): void
    {
        $ids = collect($names)->map(fn ($n) => trim($n))->filter()->unique()
            ->map(fn ($n) => Tag::firstOrCreate(['name' => $n])->id)->all();
        $this->tags()->sync($ids);
    }
}
