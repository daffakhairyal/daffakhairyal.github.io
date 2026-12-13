<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('closing_enabled')->default(true)->after('dresscode_photos');
            $table->string('closing_heading', 180)->nullable()->after('closing_enabled');
            $table->text('closing_body')->nullable()->after('closing_heading');
            $table->string('closing_subheading', 180)->nullable()->after('closing_body');
            $table->string('closing_couple_label', 140)->nullable()->after('closing_subheading');
            $table->string('closing_groom_family', 220)->nullable()->after('closing_couple_label');
            $table->string('closing_bride_family', 220)->nullable()->after('closing_groom_family');
            $table->string('closing_cohosts_title', 120)->nullable()->after('closing_bride_family');
            $table->text('closing_cohosts')->nullable()->after('closing_cohosts_title');
            $table->json('section_backgrounds')->nullable()->after('closing_cohosts');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn([
                'closing_enabled',
                'closing_heading',
                'closing_body',
                'closing_subheading',
                'closing_couple_label',
                'closing_groom_family',
                'closing_bride_family',
                'closing_cohosts_title',
                'closing_cohosts',
                'section_backgrounds',
            ]);
        });
    }
};
