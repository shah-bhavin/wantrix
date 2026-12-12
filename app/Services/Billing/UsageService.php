<?php

namespace App\Services\Billing;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WhatsappAccount;

/** Counts how much of the plan a business has already used. Keys match the plan's max_* columns. */
class UsageService
{
    public function count(Vendor $vendor, string $key): int
    {
        $id = $vendor->id;

        return match ($key) {
            'contacts' => Contact::withoutGlobalScope('vendor')->where('vendor_id', $id)->count(),
            'members' => User::where('vendor_id', $id)->count()
                + Invitation::withoutGlobalScope('vendor')->where('vendor_id', $id)->where('expires_at', '>', now())->count(),
            'numbers' => WhatsappAccount::withoutGlobalScope('vendor')->where('vendor_id', $id)->count(),
            'campaigns_per_month' => Campaign::withoutGlobalScope('vendor')->where('vendor_id', $id)
                ->where('created_at', '>=', now()->startOfMonth())->count(),
            'messages_per_month' => Message::withoutGlobalScope('vendor')->where('vendor_id', $id)
                ->where('direction', MessageDirection::Out->value)->where('status', '!=', MessageStatus::Failed->value)
                ->where('created_at', '>=', now()->startOfMonth())->count(),
            default => 0,
        };
    }

    /** Everything at once, for the billing page. */
    public function summary(Vendor $vendor): array
    {
        $rows = [];
        foreach (['contacts' => 'Contacts', 'members' => 'Team members', 'numbers' => 'WhatsApp numbers',
            'campaigns_per_month' => 'Campaigns this month', 'messages_per_month' => 'Messages this month'] as $key => $label) {
            $rows[] = ['label' => $label, 'used' => $this->count($vendor, $key), 'limit' => $vendor->limit($key)];
        }
        return $rows;
    }
}
