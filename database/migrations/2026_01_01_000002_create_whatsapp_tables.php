<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** WhatsApp numbers, contacts, chats and messages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('connection', 12)->default('manual');               // manual | embedded
            $t->string('phone_number_id')->unique();
            $t->string('waba_id')->nullable();
            $t->string('business_id', 40)->nullable();
            $t->string('display_phone')->nullable();
            $t->text('access_token');                                      // encrypted
            $t->text('app_secret')->nullable();                            // encrypted
            $t->string('verify_token');
            $t->uuid('webhook_key')->unique();                             // part of this number's webhook URL
            $t->text('register_pin')->nullable();                          // encrypted
            $t->boolean('is_active')->default(true);
            $t->boolean('webhook_subscribed')->default(false);
            $t->unsignedInteger('daily_send_cap')->default(1000);
            $t->unsignedInteger('consecutive_failures')->default(0);
            $t->timestamp('paused_until')->nullable();
            $t->timestamp('last_webhook_at')->nullable();                  // proves Meta can reach us
            $t->timestamps();
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('wa_id', 32);                                       // phone digits with country code
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->text('notes')->nullable();
            $t->json('custom_fields')->nullable();
            $t->string('source', 16)->nullable();                          // inbound | manual | import | shopify | webhook
            $t->boolean('opted_in')->default(true);
            $t->timestamp('last_message_at')->nullable();
            $t->timestamps();
            $t->unique(['vendor_id', 'wa_id']);
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('color')->default('#10b981');
            $t->timestamps();
            $t->unique(['vendor_id', 'name']);
        });

        Schema::create('contact_tag', function (Blueprint $t) {
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['contact_id', 'tag_id']);
        });

        // One conversation per (WhatsApp number, contact).
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('open');                     // open | pending | closed
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('last_message_at')->nullable();
            $t->timestamp('last_inbound_at')->nullable();
            $t->unsignedInteger('unread_count')->default(0);
            $t->boolean('bot_enabled')->default(true);
            $t->unsignedInteger('bot_replies_count')->default(0);
            $t->timestamps();
            $t->unique(['whatsapp_account_id', 'contact_id']);
            $t->index(['vendor_id', 'status', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
            $t->string('wamid')->nullable()->unique();                     // WhatsApp's own message id
            $t->string('direction', 3);                                    // in | out
            $t->string('type', 16)->default('text');
            $t->text('body')->nullable();
            $t->json('payload')->nullable();
            $t->string('status', 12)->default('received');
            $t->text('error')->nullable();
            $t->string('source', 16)->default('contact');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['conversation_id', 'id']);
            $t->index(['vendor_id', 'direction', 'created_at']);
            $t->index(['whatsapp_account_id', 'direction', 'created_at']);
        });

        Schema::create('conversation_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        // Raw copy of what Meta / Razorpay / Shopify sent us. Great for "why did my chat not arrive?".
        Schema::create('webhook_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('vendor_id')->nullable()->index();
            $t->unsignedBigInteger('whatsapp_account_id')->nullable();
            $t->string('source', 12);                                      // meta | razorpay
            $t->string('event')->nullable();
            $t->json('payload');
            $t->string('status', 10)->default('received');                 // received | processed | failed
            $t->text('error')->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['webhook_logs', 'conversation_notes', 'messages', 'conversations', 'contact_tag', 'tags', 'contacts', 'whatsapp_accounts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
