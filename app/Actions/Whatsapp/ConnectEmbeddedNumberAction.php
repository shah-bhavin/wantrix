<?php

namespace App\Actions\Whatsapp;

use App\Enums\ConnectionType;
use App\Models\Vendor;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApi;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\EmbeddedSignupService;
use App\Support\Audit;
use App\Support\VendorContext;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Finishes the "Connect WhatsApp number" popup: code -> token -> save -> webhook, register, templates. */
class ConnectEmbeddedNumberAction
{
    public function __construct(protected EmbeddedSignupService $signup) {}

    /** @return array{0: WhatsappAccount, 1: array} the number and a list of warnings */
    public function execute(Vendor $vendor, array $data): array
    {
        $existing = VendorContext::withoutVendor(fn () => WhatsappAccount::where('phone_number_id', $data['phone_number_id'])->first());
        if ($existing && $existing->vendor_id !== $vendor->id) {
            throw ValidationException::withMessages(['signup' => 'This number is already connected to another business.']);
        }
        if (! $existing && ! $vendor->hasRoomFor('numbers')) {
            throw ValidationException::withMessages(['signup' => 'Your plan\'s WhatsApp number limit is reached. Upgrade to add another number.']);
        }

        try {
            $token = $this->signup->exchangeCode($data['code']);
        } catch (CloudApiException $e) {
            throw ValidationException::withMessages(['signup' => $e->getMessage()]);
        }

        $account = $existing ?? new WhatsappAccount([
            'vendor_id' => $vendor->id, 'phone_number_id' => $data['phone_number_id'], 'verify_token' => Str::random(32),
            'webhook_key' => (string) Str::uuid(), 'daily_send_cap' => 1000,
        ]);
        $account->access_token = $token;
        $account->waba_id = $data['waba_id'];

        try {   // the new token only works for numbers the customer really granted: this proves ownership
            $profile = (new CloudApi($account))->profile();
        } catch (CloudApiException $e) {
            throw ValidationException::withMessages(['signup' => 'Meta did not give access to that number: '.$e->getMessage()]);
        }

        $account->display_phone = $profile['display_phone_number'] ?? $account->display_phone;
        $account->name = $account->name ?: ($data['name'] ?? ($profile['verified_name'] ?? 'WhatsApp number'));
        $account->register_pin = $account->register_pin ?: (string) random_int(100000, 999999);
        $account->connection = ConnectionType::Embedded;
        $account->business_id = $data['business_id'] ?? $account->business_id;
        $account->is_active = true;
        $account->save();

        Audit::log('whatsapp.embedded_signup', "account:{$account->id}");
        return [$account, $this->signup->finishSetup($account)];
    }
}
