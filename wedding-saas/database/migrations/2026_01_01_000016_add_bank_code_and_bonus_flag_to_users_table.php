<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('bonus_quota_granted_at')->nullable()->after('free_used');
            $table->string('payout_bank_code', 16)->nullable()->after('payout_bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bonus_quota_granted_at', 'payout_bank_code']);
        });
    }
};
