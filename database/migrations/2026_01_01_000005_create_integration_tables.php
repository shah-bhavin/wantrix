<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** API keys, outbound webhooks, website webhooks, Shopify and their activity log. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('prefix', 12);
            $t->string('key_hash', 64)->unique();
            $t->string('role', 12)->default('operator');
            $t->json('allowed_accounts')->nullable();                      // null = all numbers
            $t->json('allowed_chats')->nullable();                         // null = all chats
            $t->json('allowed_ips')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('outbound_webhooks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('url', 1000);
            $t->string('secret');                                          // encrypted
            $t->json('events');
            $t->json('filters')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('outbound_webhook_id')->constrained()->cascadeOnDelete();
            $t->string('event');
            $t->json('payload');
            $t->unsignedSmallInteger('status_code')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->text('error')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });

        // "Any website can send a WhatsApp message": one secret URL per hook.
        Schema::create('inbound_hooks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $t->string('mode', 8)->default('template');                    // template | text
            $t->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $t->string('phone_field')->default('phone');
            $t->string('name_field')->nullable()->default('name');
            $t->json('variables')->nullable();
            $t->text('text_body')->nullable();
            $t->string('country_code', 5)->nullable();
            $t->string('tag')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('calls_count')->default(0);
            $t->timestamp('last_called_at')->nullable();
            $t->timestamps();
        });

        Schema::create('shopify_stores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('shop_domain')->nullable();
            $t->uuid('webhook_key')->unique();
            $t->text('webhook_secret');                                    // encrypted
            $t->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $t->string('country_code', 5)->nullable();
            $t->json('rules');
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_event_at')->nullable();
            $t->timestamps();
        });

        Schema::create('integration_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('source', 12);                                      // webhook | shopify
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('event');
            $t->string('status', 10);
            $t->string('phone', 32)->nullable();
            $t->text('detail')->nullable();
            $t->unsignedBigInteger('message_id')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['integration_logs', 'shopify_stores', 'inbound_hooks', 'webhook_deliveries', 'outbound_webhooks', 'api_keys'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
