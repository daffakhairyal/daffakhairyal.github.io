<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('invitation_id')->nullable()->constrained('invitations')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('discount_id')->nullable()->constrained('discounts')->nullOnDelete();
            $table->string('discount_code', 40)->nullable();
            $table->foreignId('referrer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('base_amount')->default(0);
            $table->unsignedBigInteger('promo_discount_amount')->default(0);
            $table->unsignedBigInteger('referral_discount_amount')->default(0);
            $table->unsignedBigInteger('final_amount')->default(0);
            $table->string('status', 20)->default('pending'); // pending | paid | expired | failed | cancelled
            $table->string('payment_gateway', 30)->default('doku');
            $table->string('payment_channel', 60)->nullable();
            $table->text('payment_url')->nullable();
            $table->string('gateway_reference', 120)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('order_amount');
            $table->decimal('commission_rate', 5, 2)->default(10.00);
            $table->unsignedBigInteger('commission_amount');
            $table->string('status', 20)->default('approved'); // approved | paid_out | cancelled
            $table->timestamp('paid_out_at')->nullable();
            $table->string('payout_note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('orders');
    }
};
