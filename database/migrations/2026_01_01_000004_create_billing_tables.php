<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Plans, subscriptions, Razorpay payments, agent commissions and payouts. All money is stored in paise (Rs 1 = 100 paise). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('price_paise')->default(0);
            $t->string('currency', 3)->default('INR');
            $t->unsignedSmallInteger('duration_days');                     // subscription closes after this many days
            $t->unsignedSmallInteger('trial_days')->default(0);            // used when this is the default (signup) plan
            // Limits. NULL means unlimited.
            $t->unsignedInteger('max_contacts')->nullable();
            $t->unsignedInteger('max_members')->nullable();
            $t->unsignedInteger('max_numbers')->nullable();
            $t->unsignedInteger('max_campaigns_per_month')->nullable();
            $t->unsignedInteger('max_messages_per_month')->nullable();
            $t->json('features')->nullable();                              // ["campaigns","automations",...]
            $t->boolean('is_active')->default(true);
            $t->boolean('is_default')->default(false);                     // new signups start on this plan's trial
            $t->boolean('is_popular')->default(false);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->string('status', 12);                                      // trial | active | expired | cancelled
            $t->string('source', 12)->default('payment');                  // trial | payment | admin
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->timestamp('cancelled_at')->nullable();
            $t->unsignedSmallInteger('last_reminder_days')->nullable();    // 3 or 1 once a reminder email was sent
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'status', 'ends_at']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $t->string('razorpay_order_id')->unique();
            $t->string('razorpay_payment_id')->nullable()->unique();
            $t->string('razorpay_signature')->nullable();
            $t->unsignedBigInteger('amount_paise');
            $t->string('currency', 3)->default('INR');
            $t->string('status', 10)->default('created');
            $t->string('method', 20)->nullable();                          // upi, card, netbanking ...
            $t->timestamp('paid_at')->nullable();
            $t->text('failure_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('amount_paise');
            $t->string('method', 8)->nullable();
            $t->string('destination')->nullable();                         // UPI id / bank account at the time of payment
            $t->string('reference')->nullable();                           // UTR / transaction number
            $t->text('notes')->nullable();
            $t->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('paid_at');
            $t->timestamps();
        });

        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('base_paise');                          // payment amount without GST
            $t->decimal('percent', 5, 2);                                  // snapshot of the agent's % at that time
            $t->unsignedBigInteger('amount_paise');
            $t->string('status', 10)->default('pending');                  // pending | payable | paid | cancelled
            $t->timestamp('payable_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('payout_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['agent_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['commissions', 'payouts', 'payments', 'subscriptions', 'plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
