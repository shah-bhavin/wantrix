<?php

namespace App\Models;

use App\Enums\BotTrigger;
use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotFlow extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['trigger' => BotTrigger::class, 'keywords' => 'array', 'nodes' => 'array', 'settings' => 'array', 'is_active' => 'boolean'];

    public function sessions(): HasMany { return $this->hasMany(BotSession::class); }

    /** The step that starts the flow (the first one unless start_node says otherwise). */
    public function startNode(): ?array
    {
        return ($this->start_node ? $this->node($this->start_node) : null) ?? ($this->nodes[0] ?? null);
    }

    public function node(string $id): ?array
    {
        foreach ($this->nodes ?? [] as $n) {
            if (($n['id'] ?? null) === $id) {
                return $n;
            }
        }
        return null;
    }
}
