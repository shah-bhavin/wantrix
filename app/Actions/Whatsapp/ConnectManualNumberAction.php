<?php

namespace App\Actions\Whatsapp;

use App\Enums\ConnectionType;
use App\Models\Vendor;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApi;
use App\Services\Whatsapp\CloudApiException;
use App\Support\Audit;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Connect a number by pasting its Cloud API details. We test them with Meta before saving. */
class ConnectManualNumberAction
{
    public function execute(Vendor $vendor, array $data): WhatsappAccount
    {
        if (! $vendor->hasRoomFor('numbers')) {
            throw ValidationException::withMessages(['phone_number_id' => 'Your plan\'s WhatsApp number limit is reached. Upgrade to add another number.']);
        }

        $account = new WhatsappAccount([
            'vendor_id' => $vendor->id, 'name' => $data['name'], 'connection' => ConnectionType::Manual,
            'phone_number_id' => $data['phone_number_id'], 'waba_id' => $data['waba_id'] ?? null,
            'access_token' => $data['access_token'], 'app_secret' => $data['app_secret'] ?? null,
            'verify_token' => Str::random(32), 'webhook_key' => (string) Str::uuid(), 'daily_send_cap' => $data['daily_send_cap'] ?? 1000,
        ]);

        try {
            $account->display_phone = (new CloudApi($account))->profile()['display_phone_number'] ?? null;
        } catch (CloudApiException $e) {
            throw ValidationException::withMessages(['access_token' => "Meta rejected these details (code {$e->getCode()}): {$e->getMessage()}"]);
        }

        $account->save();
        Audit::log('whatsapp.connected', "account:{$account->id}");
        return $account;
    }
}
