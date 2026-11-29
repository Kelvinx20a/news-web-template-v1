<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Ad extends Model
{
    use SoftDeletes;

    public const SLOTS = ['leaderboard', 'banner', 'rectangle', 'halfpage'];

    public const DEFAULT_SIZES = [
        'leaderboard' => [970, 90],
        'banner' => [728, 90],
        'rectangle' => [300, 250],
        'halfpage' => [300, 600],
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
        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path);
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) return 'Nonaktif';
        if ($this->starts_at?->isFuture()) return 'Terjadwal';
        if ($this->ends_at?->isPast()) return 'Selesai';

        return 'Tayang';
    }
}
