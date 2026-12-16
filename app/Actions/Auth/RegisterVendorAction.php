<?php

namespace App\Actions\Auth;

use App\Actions\Billing\StartTrialAction;
use App\Enums\UserType;
use App\Enums\VendorRole;
use App\Models\Agent;
use App\Models\AiSetting;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use App\Models\Vendor;
use App\Support\VendorContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Sign-up: creates the business, its owner login, starter data and a free trial. Remembers which agent referred it. */
class RegisterVendorAction
{
    public function __construct(protected StartTrialAction $startTrial) {}

    public function execute(array $data, ?string $referralCode = null): User
    {
        return DB::transaction(function () use ($data, $referralCode) {
            $agent = $referralCode ? Agent::where('referral_code', $referralCode)->where('is_active', true)->first() : null;

                        // The code belongs either to an agent (freelancer) or to another business. Business codes are 9 characters and start with "biz".
            $referrer = ($referralCode && ! $agent) ? Vendor::where('referral_code', $referralCode)->first() : null;

            $vendor = Vendor::create([
                'name' => $data['company'],
                'slug' => Str::slug($data['company']).'-'.Str::lower(Str::random(5)),
                'email' => $data['email'],
                'agent_id' => $agent?->id,
                'referred_by_vendor_id' => $referrer?->id,
            ]);

            $vendor->ensureReferralCode();

            $user = User::create([
                'vendor_id' => $vendor->id, 'type' => UserType::Vendor, 'role' => VendorRole::Owner,
                'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
            ]);

            // Starter data so the screens are not empty on day one.
            VendorContext::run($vendor->id, function () {
                $pipeline = Pipeline::create(['name' => 'Sales']);
                foreach (['Lead', 'Contacted', 'Qualified', 'Won', 'Lost'] as $position => $name) {
                    PipelineStage::create(['pipeline_id' => $pipeline->id, 'name' => $name, 'position' => $position]);
                }
                AiSetting::create(['system_prompt' => 'You are a friendly, concise support assistant for our business on WhatsApp.']);
            });

            $this->startTrial->execute($vendor);
            return $user;
        });
    }
}
