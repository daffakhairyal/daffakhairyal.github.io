<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('theme')->default('japandi');
            $table->string('title')->default('Undangan Pernikahan');
            $table->string('hero_photo')->nullable();
            $table->string('music_path')->nullable();
            $table->text('opening_quote')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->string('event_city')->nullable();

            // Mempelai Pria
            $table->string('groom_nickname')->default('Daffa');
            $table->string('groom_full_name')->default('Daffa Khairy Almayrizq, S.Pt');
            $table->text('groom_bio')->nullable();
            $table->string('groom_parents')->nullable();
            $table->string('groom_photo')->nullable();
            $table->string('groom_instagram')->nullable();

            // Mempelai Wanita
            $table->string('bride_nickname')->default('Diva');
            $table->string('bride_full_name')->default('Diva Monica, S.Mat');
            $table->text('bride_bio')->nullable();
            $table->string('bride_parents')->nullable();
            $table->string('bride_photo')->nullable();
            $table->string('bride_instagram')->nullable();

            // Akad Nikah
            $table->string('akad_title')->default('Akad Nikah');
            $table->string('akad_date')->nullable();
            $table->string('akad_time')->nullable();
            $table->text('akad_note')->nullable();

            // Resepsi
            $table->string('resepsi_title')->default('Resepsi');
            $table->string('resepsi_date')->nullable();
            $table->string('resepsi_time')->nullable();
            $table->text('resepsi_note')->nullable();

            // Lokasi & Peta
            $table->text('venue_address')->nullable();
            $table->string('maps_url')->nullable();
            $table->text('maps_embed_url')->nullable();
            $table->string('info_bg_photo')->nullable();

            // Video Pre-Wedding
            $table->string('video_title')->default('Our Moments in Motion');
            $table->string('video_youtube_id')->nullable();
            $table->string('video_poster_photo')->nullable();
            $table->text('video_caption')->nullable();

            // Template Pesan WA Broadcast
            $table->text('wa_message_template')->nullable();

            $table->boolean('is_published')->default(true);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
