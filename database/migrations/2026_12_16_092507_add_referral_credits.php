<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Business-to-business referrals: the referrer earns BILL CREDIT (not cash) that is deducted from the next bill. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $t) {
            $t->string('referral_code', 12)->nullable()->unique()->after('slug');
            $t->foreignId('referred_by_vendor_id')->nullable()->after('agent_id')->constrained('vendors')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedBigInteger('credit_paise')->default(0)->after('amount_paise');   // referral credit used on this bill
        });

        // A ledger: every rupee of credit that is added, used or corrected is one row.
        Schema::create('credit_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();                 // who owns the credit
            $t->string('type', 12);                                                       // reward | used | adjustment
            $t->bigInteger('amount_paise');                                               // + adds credit, - spends it
            $t->string('status', 10)->default('posted');                                  // posted | cancelled
            $t->timestamp('available_at')->nullable();                                    // rewards are locked until this time (refund window)
            $t->foreignId('source_vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['vendor_id', 'status']);
            $t->unique(['type', 'payment_id', 'vendor_id']);                              // one reward / one "used" per payment
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_entries');
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('credit_paise'));
        Schema::table('vendors', function (Blueprint $t) {
            $t->dropConstrainedForeignId('referred_by_vendor_id');
            $t->dropColumn('referral_code');
        });
    }
};