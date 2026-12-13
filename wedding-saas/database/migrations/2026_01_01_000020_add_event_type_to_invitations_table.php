<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('event_type', 30)->default('wedding')->after('theme'); // wedding | official | party | syukuran
            $table->string('event_subtitle', 180)->nullable()->after('title');
            $table->string('host_name', 160)->nullable()->after('event_subtitle');
            $table->string('host_role', 140)->nullable()->after('host_name');
            $table->json('event_agenda')->nullable()->after('resepsi_note');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn([
                'event_type',
                'event_subtitle',
                'host_name',
                'host_role',
                'event_agenda',
            ]);
        });
    }
};
