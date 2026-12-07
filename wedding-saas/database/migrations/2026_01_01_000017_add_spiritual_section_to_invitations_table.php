<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('spiritual_enabled')->default(true)->after('opening_quote');
            $table->string('spiritual_title', 120)->nullable()->after('spiritual_enabled');
            $table->text('spiritual_script')->nullable()->after('spiritual_title');
            $table->boolean('spiritual_is_rtl')->default(true)->after('spiritual_script');
            $table->text('spiritual_translation')->nullable()->after('spiritual_is_rtl');
            $table->string('spiritual_source', 120)->nullable()->after('spiritual_translation');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn([
                'spiritual_enabled',
                'spiritual_title',
                'spiritual_script',
                'spiritual_is_rtl',
                'spiritual_translation',
                'spiritual_source',
            ]);
        });
    }
};
