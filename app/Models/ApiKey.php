<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\ApiKeyRole;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = [
        'role' => ApiKeyRole::class, 'allowed_accounts' => 'array', 'allowed_chats' => 'array', 'allowed_ips' => 'array',
        'last_used_at' => 'datetime', 'expires_at' => 'datetime',
    ];

    /** Creates a key. Returns [model, plain text key]. The plain key is shown once and never stored. */
    public static function issue(string $name, ApiKeyRole $role, ?array $accounts, ?array $chats, ?array $ips): array
    {
        $plain = 'wnx_'.Str::random(40);
        $key = static::create([
            'name' => $name, 'role' => $role, 'prefix' => substr($plain, 0, 8), 'key_hash' => hash('sha256', $plain),
            'allowed_accounts' => $accounts ?: null, 'allowed_chats' => $chats ?: null, 'allowed_ips' => $ips ?: null,
        ]);
        return [$key, $plain];
    }

    public function canAccessAccount(int $id): bool
    {
        return empty($this->allowed_accounts) || in_array($id, array_map('intval', $this->allowed_accounts), true);
    }

    public function canAccessChat(string $waId): bool
    {
        return empty($this->allowed_chats) || in_array($waId, $this->allowed_chats, true);
    }

    public function canWrite(): bool { return $this->role->canWrite(); }
}
