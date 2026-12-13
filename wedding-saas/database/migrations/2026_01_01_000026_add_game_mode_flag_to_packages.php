<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages')) {
            return;
        }

        $rows = DB::table('packages')->get();
        foreach ($rows as $row) {
            $flags = is_string($row->feature_flags)
                ? json_decode($row->feature_flags, true)
                : (is_array($row->feature_flags) ? $row->feature_flags : []);

            if (! is_array($flags)) {
                $flags = [];
            }

            if (! array_key_exists('game_mode', $flags)) {
                $slug = strtolower((string) $row->slug);
                $flags['game_mode'] = in_array($slug, ['exclusive', 'eksklusif', 'vip'], true);
                DB::table('packages')
                    ->where('id', $row->id)
                    ->update(['feature_flags' => json_encode($flags)]);
            }
        }
    }

    public function down(): void
    {
        // Keep feature flags intact on rollback
    }
};
