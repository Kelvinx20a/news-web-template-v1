<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\ContentCache;

class Video extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saved(fn () => ContentCache::bump(ContentCache::VIDEOS_VERSION));
        static::deleted(fn () => ContentCache::bump(ContentCache::VIDEOS_VERSION));
        static::restored(fn () => ContentCache::bump(ContentCache::VIDEOS_VERSION));
    }

    public const SOURCE_YOUTUBE = 'youtube';

    protected $fillable = [
        'video_category_id', 'title', 'slug', 'description', 'source_type',
        'youtube_id', 'is_active', 'sort_order', 'published_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'published_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(VideoCategory::class, 'video_category_id');
    }

    public function translations()
    {
        return $this->hasMany(VideoTranslation::class);
    }

    /** Deskripsi siap tayang untuk locale aktif, dengan Bahasa Indonesia sebagai cadangan. */
    public function getLocalizedDescriptionAttribute(): string
    {
        $description = (string) ($this->description ?? '');
        $locale = app()->getLocale();
        if ($locale === config('kronika.default_locale') || $description === '') {
            return $description;
        }

        $translation = $this->relationLoaded('translations')
            ? $this->translations->first(fn ($item) => $item->locale === $locale && $item->is_ready)
            : $this->translations()->where('locale', $locale)->where('is_ready', true)->first();

        $translated = trim((string) ($translation?->description ?? ''));

        return $translated !== '' ? $translated : $description;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('published_at')->orderBy('id');
    }

    public function getSourceLabelAttribute(): string
    {
        return 'YouTube';
    }

    public function getYoutubeUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://www.youtube.com/watch?v='.$this->youtube_id
            : null;
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://www.youtube-nocookie.com/embed/'.$this->youtube_id
            : null;
    }

    public function getPosterUrlAttribute(): ?string
    {
        // Poster selalu memakai gambar default YouTube agar tidak perlu unggah thumbnail.
        return $this->youtube_id
            ? 'https://i.ytimg.com/vi/'.$this->youtube_id.'/hqdefault.jpg'
            : null;
    }

    public function publishedLabel(): string
    {
        return $this->published_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB' ?: '-';
    }
}
