<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('is_private')->default(false)->after('is_published');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->string('invite_token', 64)->nullable()->unique()->after('invitation_id');
            $table->string('bound_device_token', 128)->nullable()->after('sent_at');
            $table->string('bound_user_agent', 255)->nullable()->after('bound_device_token');
            $table->string('bound_ip', 45)->nullable()->after('bound_user_agent');
            $table->timestamp('device_bound_at')->nullable()->after('bound_ip');
        });

        // Backfill invite_token untuk tamu yang sudah ada di database
        DB::table('guests')->whereNull('invite_token')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::table('guests')
                    ->where('id', $row->id)
                    ->update(['invite_token' => Str::random(24)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn([
                'invite_token',
                'bound_device_token',
                'bound_user_agent',
                'bound_ip',
                'device_bound_at',
            ]);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('is_private');
        });
    }
};
