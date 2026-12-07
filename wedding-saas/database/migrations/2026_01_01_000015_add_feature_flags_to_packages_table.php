<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('feature_flags')->nullable()->after('features');
            $table->unsignedInteger('max_guests')->nullable()->after('feature_flags');
            $table->unsignedInteger('max_galleries')->nullable()->after('max_guests');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['feature_flags', 'max_guests', 'max_galleries']);
        });
    }
};
