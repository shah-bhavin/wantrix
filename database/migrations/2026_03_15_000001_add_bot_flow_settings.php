<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // working hours for the "outside hours" trigger, plus the "customer stopped answering" timeout
        Schema::table('bot_flows', function (Blueprint $t) {
            $t->json('settings')->nullable()->after('nodes');
        });
    }

    public function down(): void
    {
        Schema::table('bot_flows', fn (Blueprint $t) => $t->dropColumn('settings'));
    }
};
