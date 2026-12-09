<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use App\Services\ContentCache;

class Ad extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saved(fn () => ContentCache::bump(ContentCache::ADS_VERSION));
        static::deleted(fn () => ContentCache::bump(ContentCache::ADS_VERSION));
        static::restored(fn () => ContentCache::bump(ContentCache::ADS_VERSION));
    }

    public const SLOTS = ['leaderboard', 'billboard', 'banner', 'inline', 'rectangle', 'halfpage'];

    /** Slot yang punya penempatan publik aktif. Billboard disimpan hanya untuk kompatibilitas data lama. */
    public const PUBLIC_SLOTS = ['leaderboard', 'banner', 'inline', 'rectangle', 'halfpage'];

    public const DEFAULT_SIZES = [
        'leaderboard' => [1200, 200],
        'billboard' => [970, 250],
        'banner' => [1200, 200],
        'inline' => [1200, 200],
        'rectangle' => [300, 250],
        'halfpage' => [340, 680],
    ];

    protected $fillable = [
        'name', 'slot', 'image_path', 'target_url', 'width', 'height',
        'starts_at', 'ends_at', 'sort_order', 'is_active', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'width' => 'integer',
        'height' => 'integer',
        'sort_order' => 'integer',
        'impressions' => 'integer',
        'clicks' => 'integer',
    ];

    public function scopeForSlot($query, string $slot)
    {
        return $query->where('slot', $slot);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeApplicable($query, ?Carbon $at = null)
    {
        $at = $at ?? now();

        return $query
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $at));
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute(): string
    {
        $url = \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path);

        // URL relatif supaya tetap tampil di localhost, 127.0.0.1, maupun domain produksi.
        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        // Gambar baru harus langsung terlihat setelah edit tanpa cache browser lama.
        return $this->updated_at
            ? $path.'?v='.$this->updated_at->getTimestamp()
            : $path;
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) return 'Nonaktif';
        if ($this->starts_at?->isFuture()) return 'Terjadwal';
        if ($this->ends_at?->isPast()) return 'Selesai';

        return 'Tayang';
    }
}
