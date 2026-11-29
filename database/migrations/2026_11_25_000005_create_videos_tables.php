<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->string('color', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('legacy_media_id')->nullable();
            $table->string('title', 180);
            $table->string('slug', 220)->unique();
            $table->text('description')->nullable();
            $table->string('source_type', 20)->default('youtube');
            $table->string('youtube_id', 32)->nullable();
            $table->string('stream_url', 500)->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->boolean('is_live')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'published_at']);
            $table->index('legacy_media_id');
        });

        Schema::create('video_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
        });

        $this->migrateLegacyMedia();
    }

    public function down(): void
    {
        Schema::dropIfExists('video_schedules');
        Schema::dropIfExists('videos');
        Schema::dropIfExists('video_categories');
    }

    /**
     * Video yang dulu tersimpan sebagai media artikel dipindahkan sebagai
     * entri video mandiri. Media lama sengaja tidak dihapus.
     */
    private function migrateLegacyMedia(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        $rows = DB::table('media')
            ->where(function ($query) {
                $query->where('type', 'video')->orWhere('disk', 'youtube');
            })
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $isYoutube = $row->disk === 'youtube' || str_contains((string) $row->mime, 'youtube');
            $base = Str::slug(Str::limit((string) $row->original_name, 120, '')) ?: 'video-'.$row->id;
            $slug = $base;
            $suffix = 2;
            while (DB::table('videos')->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }

            DB::table('videos')->insert([
                'title' => Str::limit((string) $row->original_name ?: 'Video '.$row->id, 180, ''),
                'slug' => $slug,
                'description' => $row->caption ?: null,
                'source_type' => $isYoutube ? 'youtube' : 'stream',
                'youtube_id' => $isYoutube ? $row->path : null,
                'stream_url' => $isYoutube ? null : '/storage/'.$row->path,
                'thumbnail_url' => $isYoutube ? 'https://i.ytimg.com/vi/'.$row->path.'/hqdefault.jpg' : null,
                'legacy_media_id' => $row->id,
                'is_live' => false,
                'is_active' => true,
                'sort_order' => (int) ($row->sort_order ?? 0),
                'published_at' => $row->created_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
