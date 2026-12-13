<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus ID video YouTube placeholder bawaan agar section Video hanya tampil jika user benar-benar mengisi/mengunggah video
        DB::table('invitations')
            ->where('video_youtube_id', 'ysz5S6PUM-U')
            ->update(['video_youtube_id' => null]);
    }

    public function down(): void
    {
        // No-op: tidak mengembalikan video placeholder
    }
};
