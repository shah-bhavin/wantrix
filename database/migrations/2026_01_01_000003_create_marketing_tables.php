<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Templates, campaigns, automations, sales pipeline, AI. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('language', 12)->default('en_US');
            $t->string('category', 16)->default('marketing');
            $t->string('status', 12)->default('pending');
            $t->json('components');
            $t->string('meta_id')->nullable();
            $t->timestamps();
            $t->unique(['whatsapp_account_id', 'name', 'language']);
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('template_id')->constrained('templates')->cascadeOnDelete();
            $t->string('name');
            $t->json('variables')->nullable();
            $t->json('tag_ids')->nullable();
            $t->string('status', 12)->default('draft');
            $t->unsignedSmallInteger('delay_seconds')->default(2);
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('campaign_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 12)->default('pending');
            $t->text('error')->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'contact_id']);
        });

        Schema::create('automations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('trigger', 16);
            $t->json('trigger_config')->nullable();
            $t->json('conditions')->nullable();
            $t->json('actions');
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('run_count')->default(0);
            $t->timestamps();
        });

        Schema::create('pipelines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('pipeline_stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stage_id')->constrained('pipeline_stages')->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->decimal('value', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('knowledge_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->longText('content');
            $t->timestamps();
        });

        Schema::create('ai_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('provider', 16)->default('openai');
            $t->text('api_key')->nullable();                               // encrypted
            $t->string('model')->nullable();
            $t->text('system_prompt')->nullable();
            $t->boolean('auto_reply_enabled')->default(false);
            $t->unsignedSmallInteger('max_replies')->default(5);
            $t->string('handoff_message')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ai_settings', 'knowledge_documents', 'deals', 'pipeline_stages', 'pipelines', 'automations', 'campaign_recipients', 'campaigns', 'templates'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
