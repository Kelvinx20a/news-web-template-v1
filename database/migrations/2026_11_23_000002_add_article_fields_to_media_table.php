<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->foreignId('article_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->string('caption')->nullable()->after('alt');
            $table->boolean('is_cover')->default(false)->after('caption');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_cover');
            $table->index(['article_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex(['article_id', 'sort_order']);
            $table->dropConstrainedForeignId('article_id');
            $table->dropColumn(['caption', 'is_cover', 'sort_order']);
        });
    }
};
