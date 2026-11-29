<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->longText('description')->nullable();
            $table->boolean('is_ready')->default(false);
            $table->timestamps();
            $table->unique(['video_id', 'locale']);
        });

        Schema::create('breaking_news_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('breaking_news_id')->constrained('breaking_news')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title', 255);
            $table->boolean('is_ready')->default(false);
            $table->timestamps();
            $table->unique(['breaking_news_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('breaking_news_translations');
        Schema::dropIfExists('video_translations');
    }
};
