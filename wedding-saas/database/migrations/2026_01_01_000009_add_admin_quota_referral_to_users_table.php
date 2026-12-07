<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_superadmin')->default(false)->after('password');
            $table->unsignedInteger('free_quota')->default(3)->after('is_superadmin');
            $table->unsignedInteger('free_used')->default(0)->after('free_quota');
            $table->string('referral_code', 32)->nullable()->unique()->after('free_used');
            $table->foreignId('referred_by')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            $table->timestamp('referral_discount_used_at')->nullable()->after('referred_by');
            $table->string('payout_bank_name', 60)->nullable()->after('referral_discount_used_at');
            $table->string('payout_account_number', 60)->nullable()->after('payout_bank_name');
            $table->string('payout_account_holder', 120)->nullable()->after('payout_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by');
            $table->dropColumn([
                'is_superadmin',
                'free_quota',
                'free_used',
                'referral_code',
                'referral_discount_used_at',
                'payout_bank_name',
                'payout_account_number',
                'payout_account_holder',
            ]);
        });
    }
};
