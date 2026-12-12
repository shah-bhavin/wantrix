<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\TemplateStatus;
use App\Enums\TemplateCategory;

class Template extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['components' => 'array', 'status' => TemplateStatus::class, 'category' => TemplateCategory::class];

    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }

    public function component(string $type): ?array
    {
        foreach ($this->components ?? [] as $c) {
            if (strtoupper($c['type'] ?? '') === strtoupper($type)) return $c;
        }
        return null;
    }

    public function bodyText(): string { return $this->component('BODY')['text'] ?? ''; }

    /** How many {{1}}, {{2}} ... placeholders the body has. */
    public function variableCount(): int
    {
        preg_match_all('/\{\{(\d+)\}\}/', $this->bodyText(), $m);
        return $m[1] ? max(array_map('intval', $m[1])) : 0;
    }

    /** Body text with the variables filled in (used for the chat preview). */
    public function render(array $vars): string
    {
        return preg_replace_callback('/\{\{(\d+)\}\}/', fn ($m) => $vars[(int) $m[1] - 1] ?? $m[0], $this->bodyText());
    }
}
