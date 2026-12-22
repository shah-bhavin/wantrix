<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 1) "customer deleted this message"   2) chatbot flows (buttons, lists, questions) and their running state. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $t) {
            $t->timestamp('revoked_at')->nullable()->after('read_at');      // set when the customer deleted the message
        });

        Schema::create('bot_flows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('trigger', 16);                                       // keyword | first_message | default
            $t->json('keywords')->nullable();
            $t->string('match', 12)->default('contains');                    // contains | exact | starts_with
            $t->string('start_node', 20)->nullable();
            $t->json('nodes');                                               // the steps of the chatbot
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('run_count')->default(0);
            $t->timestamps();
        });

        // Where each conversation currently is inside a flow, plus the answers collected so far.
        Schema::create('bot_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('bot_flow_id')->constrained()->cascadeOnDelete();
            $t->string('current_node', 20)->nullable();
            $t->json('variables')->nullable();
            $t->string('status', 10)->default('running');                    // running | waiting | finished
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_sessions');
        Schema::dropIfExists('bot_flows');
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn('revoked_at'));
    }
};
