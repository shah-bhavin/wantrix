<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quick links, QR codes and the website chat button, with counts of clicks, scans and chats started. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quick_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 12)->unique();                                          // the short address: /q/CODE
            $t->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
            $t->string('phone', 20)->nullable();                                       // overrides the number of the connected account
            $t->text('message')->nullable();                                           // the text WhatsApp opens with
            $t->boolean('add_ref')->default(true);                                     // adds [ref:CODE] so we can count the chats it started
            $t->string('tag')->nullable();                                             // added to every contact who starts a chat from this link
            $t->boolean('is_active')->default(true);
            // website chat button
            $t->string('widget_text', 60)->default('Chat with us');
            $t->string('widget_greeting', 160)->nullable();
            $t->string('widget_color', 7)->default('#25D366');
            $t->string('widget_position', 5)->default('right');
            $t->unsignedSmallInteger('widget_delay')->default(3);
            // numbers
            $t->unsignedInteger('clicks_count')->default(0);
            $t->unsignedInteger('scans_count')->default(0);
            $t->unsignedInteger('widget_count')->default(0);
            $t->unsignedInteger('chats_count')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->timestamps();
        });

        Schema::create('quick_link_hits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quick_link_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('source', 8);                                                   // link | qr | widget | chat
            $t->timestamp('created_at')->nullable();
            $t->index(['quick_link_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_link_hits');
        Schema::dropIfExists('quick_links');
    }
};
