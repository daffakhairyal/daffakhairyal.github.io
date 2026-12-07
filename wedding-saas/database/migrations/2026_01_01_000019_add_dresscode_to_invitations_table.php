<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('dresscode_enabled')->default(true)->after('info_bg_photo');
            $table->string('dresscode_title', 120)->nullable()->after('dresscode_enabled');
            $table->text('dresscode_note')->nullable()->after('dresscode_title');
            $table->json('dresscode_colors')->nullable()->after('dresscode_note');
            $table->json('dresscode_photos')->nullable()->after('dresscode_colors');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn([
                'dresscode_enabled',
                'dresscode_title',
                'dresscode_note',
                'dresscode_colors',
                'dresscode_photos',
            ]);
        });
    }
};
