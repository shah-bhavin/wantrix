<?php

namespace App\Actions\Agents;

use App\Enums\CommissionRule;
use App\Enums\UserType;
use App\Models\Agent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Super admin creates an agent: one login (user) + one agent profile with commission settings. */
class CreateAgentAction
{
    public function execute(array $data): Agent
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'type' => UserType::Agent, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);

            return Agent::create([
                'user_id' => $user->id, 'referral_code' => Agent::newReferralCode(),
                'commission_percent' => $data['commission_percent'],
                'commission_rule' => CommissionRule::from($data['commission_rule']),
            ]);
        });
    }
}
