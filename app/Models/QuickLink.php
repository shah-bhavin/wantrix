<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuickLink extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['add_ref' => 'boolean', 'is_active' => 'boolean', 'last_hit_at' => 'datetime'];

    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }
    public function hits(): HasMany { return $this->hasMany(QuickLinkHit::class); }

    /** The short address people click or scan. */
    public function shortUrl(?string $source = null): string
    {
        return url('/q/'.$this->code).($source ? '?s='.$source : '');
    }

    /** Digits only, as wa.me wants them. */
    public function number(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($this->phone ?: $this->account?->display_phone ?: WhatsappAccount::orderBy('id')->value('display_phone')));
        return $digits !== '' ? $digits : null;
    }

    /** Where the click really goes: the WhatsApp chat, with the text already typed. */
    public function whatsappUrl(): ?string
    {
        $number = $this->number();
        if (! $number) {
            return null;
        }
        $text = trim((string) $this->message);
        if ($this->add_ref) {
            $text = trim($text.' [ref:'.$this->code.']');
        }
        return 'https://wa.me/'.$number.($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
