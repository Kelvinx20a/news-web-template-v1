<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\ContentCache;

class VideoCategory extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => ContentCache::bump(ContentCache::VIDEOS_VERSION));
        static::deleted(fn () => ContentCache::bump(ContentCache::VIDEOS_VERSION));
    }
    protected $fillable = ['name', 'slug', 'color', 'sort_order', 'is_active', 'is_default'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function videos()
    {
        return $this->hasMany(Video::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
