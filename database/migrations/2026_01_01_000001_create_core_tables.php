<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who uses the app: agents (resellers), vendors (businesses), their users, invitations and the audit log. */
return new class extends Migration
{
    public function up(): void
    {
        // Agents earn commission for the businesses they bring in. One agent = one login (users table).
        Schema::create('agents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('referral_code', 16)->unique();
            $t->decimal('commission_percent', 5, 2)->default(20);
            $t->string('commission_rule', 16)->default('every_payment');   // first_payment | every_payment
            $t->boolean('is_active')->default(true);
            // Where we send the agent's money
            $t->string('payout_method', 8)->nullable();                    // upi | bank
            $t->string('upi_id')->nullable();
            $t->string('bank_account_name')->nullable();
            $t->text('bank_account_number')->nullable();                   // encrypted
            $t->string('bank_ifsc', 16)->nullable();
            $t->string('bank_name')->nullable();
            $t->string('pan', 12)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // A vendor = one business using Wantrix (the old "tenant" / "workspace").
        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('email')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('default_country_code', 5)->default('91');          // added to local phone numbers
            $t->string('gstin', 20)->nullable();                           // printed on invoices
            $t->text('address')->nullable();
            $t->boolean('is_suspended')->default(false);                   // super admin can block a business
            $t->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('vendor_id')->nullable()->after('id')->constrained('vendors')->cascadeOnDelete();
            $t->string('type', 16)->default('vendor')->after('vendor_id');  // super_admin | agent | vendor
            $t->string('role', 12)->nullable()->after('password');          // owner | admin | staff | viewer (vendor users only)
            $t->string('phone', 20)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('email');
            $t->string('role', 12)->default('staff');
            $t->string('token', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('api_key_id')->nullable();
            $t->string('action');
            $t->string('subject')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('invitations');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('vendor_id');
            $t->dropColumn(['type', 'role', 'phone', 'is_active', 'last_login_at']);
        });
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('agents');
    }
};
