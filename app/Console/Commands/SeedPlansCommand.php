<?php

namespace App\Console\Commands;

use App\Enums\Feature;
use App\Models\Plan;
use Illuminate\Console\Command;

class SeedPlansCommand extends Command
{
    protected $signature = 'wantrix:seed-plans';
    protected $description = 'Create sample plans (Trial, Starter, Growth, Pro). You can edit them in the admin afterwards.';

    public function handle(): int
    {
        $all = array_map(fn (Feature $f) => $f->value, Feature::cases());

        // price is in paise and already includes GST. NULL limit = unlimited.
        $plans = [
            ['slug' => 'trial', 'name' => 'Free Trial', 'description' => 'Try everything. New businesses start here.', 'price_paise' => 0, 'duration_days' => 14, 'trial_days' => 14,
                'is_default' => true, 'is_active' => false, 'sort_order' => 0, 'max_contacts' => 500, 'max_members' => 2, 'max_numbers' => 1,
                'max_campaigns_per_month' => 2, 'max_messages_per_month' => 500, 'features' => $all],
            ['slug' => 'starter', 'name' => 'Starter', 'description' => 'For small shops starting with WhatsApp.', 'price_paise' => 49900, 'duration_days' => 30,
                'sort_order' => 1, 'max_contacts' => 2000, 'max_members' => 3, 'max_numbers' => 1, 'max_campaigns_per_month' => 5,
                'max_messages_per_month' => 5000, 'features' => ['campaigns', 'automations']],
            ['slug' => 'growth', 'name' => 'Growth', 'description' => 'Automation, AI bot and integrations for growing teams.', 'price_paise' => 149900, 'duration_days' => 30,
                'is_popular' => true, 'sort_order' => 2, 'max_contacts' => 10000, 'max_members' => 10, 'max_numbers' => 2, 'max_campaigns_per_month' => 30,
                'max_messages_per_month' => 30000, 'features' => ['campaigns', 'automations', 'ai', 'integrations']],
            ['slug' => 'pro', 'name' => 'Pro', 'description' => 'No limits. API, webhooks and MCP included.', 'price_paise' => 399900, 'duration_days' => 30,
                'sort_order' => 3, 'max_contacts' => null, 'max_members' => null, 'max_numbers' => null, 'max_campaigns_per_month' => null,
                'max_messages_per_month' => null, 'features' => $all],
            ['slug' => 'growth-yearly', 'name' => 'Growth (Yearly)', 'description' => 'Growth plan for a full year, 2 months free.', 'price_paise' => 1499000, 'duration_days' => 365,
                'sort_order' => 4, 'max_contacts' => 10000, 'max_members' => 10, 'max_numbers' => 2, 'max_campaigns_per_month' => 30,
                'max_messages_per_month' => 30000, 'features' => ['campaigns', 'automations', 'ai', 'integrations']],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
        $this->info(count($plans).' plans saved. Edit prices and limits in Admin, then Plans.');
        return self::SUCCESS;
    }
}
