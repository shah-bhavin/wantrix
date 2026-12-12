<?php

namespace App\Support;

use App\Models\AuditLog;

/** One line of "who did what" for the Audit log page. */
class Audit
{
    public static function log(string $action, ?string $subject = null, array $meta = [], ?int $apiKeyId = null): void
    {
        if (! VendorContext::id()) {
            return;
        }
        AuditLog::create([
            'user_id' => auth()->id(), 'api_key_id' => $apiKeyId, 'action' => $action,
            'subject' => $subject, 'meta' => $meta ?: null, 'ip' => request()?->ip(),
        ]);
    }
}
