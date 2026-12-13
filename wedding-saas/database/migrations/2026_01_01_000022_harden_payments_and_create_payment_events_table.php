<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable()->unique()->after('invoice_number');
            $table->timestamp('last_synced_at')->nullable()->after('expires_at');
            $table->string('failure_reason', 500)->nullable()->after('last_synced_at');

            $table->index(['invitation_id', 'status'], 'orders_invitation_status_idx');
            $table->index(['user_id', 'status'], 'orders_user_status_idx');
            $table->index(['status', 'expires_at'], 'orders_status_expires_idx');
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('invoice_number', 64)->nullable()->index();
            $table->string('event_type', 60)->index();
            $table->string('status', 30)->nullable();
            $table->string('request_id', 100)->nullable()->unique();
            $table->string('channel', 60)->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('message', 500)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_invitation_status_idx');
            $table->dropIndex('orders_user_status_idx');
            $table->dropIndex('orders_status_expires_idx');
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'last_synced_at', 'failure_reason']);
        });
    }
};
