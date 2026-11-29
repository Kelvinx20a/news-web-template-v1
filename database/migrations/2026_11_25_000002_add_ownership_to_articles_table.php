<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_id')->nullable()->after('author_id');
            $table->unsignedBigInteger('published_by_id')->nullable()->after('status');
            $table->index('owner_id');
            $table->index('published_by_id');
            $table->index(['owner_id', 'status']);
        });

        // Backfill kepemilikan artikel lama dari tautan authors.user_id.
        DB::table('authors')->whereNotNull('user_id')->orderBy('id')->get()->each(function ($author) {
            DB::table('articles')
                ->where('author_id', $author->id)
                ->whereNull('owner_id')
                ->update(['owner_id' => $author->user_id]);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['owner_id', 'status']);
            $table->dropIndex(['published_by_id']);
            $table->dropIndex(['owner_id']);
            $table->dropColumn(['owner_id', 'published_by_id']);
        });
    }
};
