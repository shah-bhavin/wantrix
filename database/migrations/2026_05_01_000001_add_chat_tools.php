<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** WhatsApp-style chat tools in the inbox: pin a chat, star a message, clear a chat, delete a chat, delete a message for me. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $t) {
            $t->timestamp('pinned_at')->nullable();      // pinned chats stay on top
            $t->timestamp('cleared_at')->nullable();     // messages before this time are hidden (Clear chat)
            $t->timestamp('hidden_at')->nullable();      // the chat is hidden from the list until a newer message arrives (Delete chat)
        });
        Schema::table('messages', function (Blueprint $t) {
            $t->timestamp('starred_at')->nullable();
            $t->timestamp('hidden_at')->nullable();      // "Delete for me": gone from your screen, the customer still has it
        });
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn(['starred_at', 'hidden_at']));
        Schema::table('conversations', fn (Blueprint $t) => $t->dropColumn(['pinned_at', 'cleared_at', 'hidden_at']));
    }
};
