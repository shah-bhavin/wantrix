<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Meta Ads: Click-to-WhatsApp ads, Lead Ads forms, and sending sales back to Meta (Conversions API). */
return new class extends Migration
{
    public function up(): void
    {
        // "When someone comes from an ad, do this" rules.
        Schema::create('ad_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('applies_to', 20)->default('click_to_whatsapp');      // click_to_whatsapp | lead_form
            $t->unsignedSmallInteger('priority')->default(100);               // smaller number = checked first
            $t->boolean('is_active')->default(true);
            // which ads does it match?
            $t->string('match_type', 12)->default('all');                     // all | ad_id | headline | message | form_id
            $t->text('match_value')->nullable();
            $t->boolean('only_new_contacts')->default(false);
            $t->unsignedSmallInteger('cooldown_hours')->default(24);          // do not repeat for the same person within this time
            $t->string('active_from', 5)->nullable();                         // optional working-hours window "09:00"
            $t->string('active_to', 5)->nullable();
            // what the CUSTOMER gets
            $t->string('customer_action', 10)->default('text');               // none | text | bot | template
            $t->text('customer_text')->nullable();
            $t->foreignId('bot_flow_id')->nullable()->constrained('bot_flows')->nullOnDelete();
            $t->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $t->json('template_vars')->nullable();
            $t->unsignedSmallInteger('delay_seconds')->default(0);
            // what YOUR TEAM gets
            $t->boolean('team_alert')->default(false);
            $t->json('team_channels')->nullable();                            // ["whatsapp","email"]
            $t->foreignId('team_template_id')->nullable()->constrained('templates')->nullOnDelete();
            $t->json('team_numbers')->nullable();
            $t->json('team_emails')->nullable();
            // CRM
            $t->string('assign_mode', 12)->default('none');                   // none | user | round_robin
            $t->foreignId('assign_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('assign_pool')->nullable();
            $t->unsignedBigInteger('last_assigned_user_id')->nullable();
            $t->string('tag')->nullable();
            $t->boolean('create_deal')->default(false);
            $t->foreignId('pipeline_id')->nullable()->constrained()->nullOnDelete();
            $t->string('capi_event', 30)->nullable();                         // tell Meta when this rule runs
            $t->unsignedInteger('runs_count')->default(0);
            $t->timestamps();
        });

        // Every time a customer arrived from an ad (the "referral" Meta puts in the webhook).
        Schema::create('ad_referrals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source_type', 12)->default('ad');                     // ad | post
            $t->string('source_id', 40)->nullable();                          // the ad id
            $t->text('source_url')->nullable();
            $t->text('headline')->nullable();
            $t->text('body')->nullable();
            $t->string('media_type', 12)->nullable();
            $t->text('media_url')->nullable();
            $t->text('ctwa_clid')->nullable();                                // Meta's click id, needed for Conversions API
            $t->foreignId('rule_id')->nullable()->constrained('ad_rules')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'source_id']);
        });

        // Facebook / Instagram lead forms.
        Schema::create('ad_leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('leadgen_id')->unique();
            $t->string('page_id', 40)->nullable();
            $t->string('form_id', 40)->nullable();
            $t->string('ad_id', 40)->nullable();
            $t->string('ad_name')->nullable();
            $t->string('campaign_name')->nullable();
            $t->string('name')->nullable();
            $t->string('phone', 32)->nullable();
            $t->string('email')->nullable();
            $t->json('answers')->nullable();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('rule_id')->nullable()->constrained('ad_rules')->nullOnDelete();
            $t->string('status', 10)->default('new');                         // new | messaged | skipped | failed
            $t->text('detail')->nullable();
            $t->timestamps();
        });

        Schema::create('meta_ad_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('page_id', 40)->nullable();
            $t->string('page_name')->nullable();
            $t->text('page_token')->nullable();                               // encrypted
            $t->boolean('lead_subscribed')->default(false);
            $t->foreignId('lead_account_id')->nullable()->constrained('whatsapp_accounts')->nullOnDelete();   // the WhatsApp number that messages lead-form leads
            $t->string('consent_field')->nullable();                          // form question that must be answered "yes" before we message
            $t->boolean('capi_enabled')->default(false);
            $t->string('capi_dataset_id', 40)->nullable();
            $t->text('capi_token')->nullable();                               // encrypted
            $t->string('capi_lead_event', 30)->default('LeadSubmitted');
            $t->string('capi_sale_event', 30)->default('Purchase');
            $t->string('capi_won_stage')->default('Won');                     // a deal moved into this stage counts as a sale
            $t->timestamps();
        });

        // What we told Meta, so you can see it worked and so nothing is sent twice.
        Schema::create('ad_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('conversation_id')->nullable();
            $t->unsignedBigInteger('deal_id')->nullable();
            $t->string('event_name', 30);
            $t->decimal('value', 12, 2)->nullable();
            $t->string('status', 10);                                         // sent | failed
            $t->text('detail')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'deal_id']);
        });
    }

    public function down(): void
    {
        foreach (['ad_events', 'meta_ad_settings', 'ad_leads', 'ad_referrals', 'ad_rules'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
