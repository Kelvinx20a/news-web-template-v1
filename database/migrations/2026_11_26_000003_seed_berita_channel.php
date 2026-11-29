<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('channels')) {
            return;
        }

        if (DB::table('channels')->where('slug', 'berita')->exists()) {
            DB::table('channels')->where('slug', 'berita')->update([
                'name' => 'Berita',
                'is_default' => true,
                'is_active' => true,
                'show_in_menu' => true,
                'sort_order' => 0,
            ]);

            return;
        }

        // Berikan urutan pertama pada kanal induk tanpa mengubah artikel existing.
        DB::table('channels')->where('slug', '!=', 'berita')->update([
            'sort_order' => DB::raw('sort_order + 1'),
        ]);

        DB::table('channels')->insert([
            'name' => 'Berita',
            'slug' => 'berita',
            'description' => 'Arsip seluruh berita yang telah terbit di KRONIKA.',
            'sort_order' => 0,
            'show_in_menu' => true,
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('channels')) {
            return;
        }

        DB::table('channels')->where('slug', 'berita')->delete();
        DB::table('channels')->where('slug', '!=', 'berita')->update([
            'sort_order' => DB::raw('GREATEST(sort_order - 1, 0)'),
        ]);
    }
};
