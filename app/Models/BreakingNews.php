<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BreakingNews extends Model
{
    use SoftDeletes;

    protected $table = 'breaking_news';

    protected $fillable = [
        'title', 'url', 'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function translations()
    {
        return $this->hasMany(BreakingNewsTranslation::class);
    }

    /** Judul siap tayang untuk locale aktif, dengan Bahasa Indonesia sebagai cadangan. */
    public function getLocalizedTitleAttribute(): string
    {
        $title = (string) ($this->title ?? '');
        $locale = app()->getLocale();
        if ($locale === config('kronika.default_locale')) {
            return $title;
        }

        $translation = $this->relationLoaded('translations')
            ? $this->translations->first(fn ($item) => $item->locale === $locale && $item->is_ready)
            : $this->translations()->where('locale', $locale)->where('is_ready', true)->first();

        $translated = trim((string) ($translation?->title ?? ''));

        return $translated !== '' ? $translated : $title;
    }

    public function scopeOrdered($query)
    {
        return $query
            ->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function host(): string
    {
        return (string) parse_url($this->url, PHP_URL_HOST);
    }
}
