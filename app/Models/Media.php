<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $fillable = [
        'user_id',
        'article_id',
        'type',
        'disk',
        'path',
        'original_name',
        'mime',
        'size_bytes',
        'alt',
        'caption',
        'is_cover',
        'sort_order',
    ];

    protected $casts = [
        'is_cover' => 'boolean',
        'size_bytes' => 'integer',
        'sort_order' => 'integer',
    ];

    protected $appends = ['is_youtube', 'embed_url', 'thumbnail_url'];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function getUrlAttribute(): string
    {
        if ($this->is_youtube) {
            return 'https://www.youtube.com/watch?v='.$this->path;
        }

        $url = Storage::disk($this->disk ?: 'public')->url($this->path);

        // Keep media links host-agnostic so the same URL works on localhost,
        // 127.0.0.1, and the production domain.
        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    public function getIsYoutubeAttribute(): bool
    {
        return $this->disk === 'youtube' || str_contains((string) $this->mime, 'youtube');
    }

    public function getIsVideoAttribute(): bool
    {
        return $this->type === 'video' || str_starts_with((string) $this->mime, 'video/');
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return $this->is_youtube
            ? 'https://www.youtube-nocookie.com/embed/'.$this->path
            : null;
    }

    public function getThumbnailUrlAttribute(): string
    {
        return $this->is_youtube
            ? 'https://i.ytimg.com/vi/'.$this->path.'/hqdefault.jpg'
            : $this->url;
    }
}
