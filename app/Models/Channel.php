<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'sort_order',
        'show_in_menu', 'is_active', 'is_default',
    ];

    protected $casts = [
        'show_in_menu' => 'boolean',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Urutan kategori mengikuti urutan section di beranda.
     */
    public const HOMEPAGE_ORDER = [
        'ekonomi-bisnis',
        'politik',
        'nasional',
        'internasional',
        'teknologi',
        'olahraga',
        'opini',
        'berita',
    ];

    public function homepageRank(): int
    {
        $rank = array_search($this->slug, self::HOMEPAGE_ORDER, true);

        return $rank === false ? 100 : $rank;
    }

    public function homepagePlacement(): string
    {
        return match ($this->slug) {
            'ekonomi-bisnis' => 'Beranda: Market Desk',
            'politik' => 'Beranda: Sorotan Politik',
            'nasional' => 'Beranda: Grid Nasional',
            'internasional' => 'Beranda: Rail Dunia',
            'teknologi' => 'Beranda: Feature Teknologi',
            'olahraga' => 'Beranda: Scoreboard',
            'opini' => 'Beranda: Opini & Esai',
            'berita' => 'Arsip seluruh berita',
            default => 'Beranda: grid kategori tambahan',
        };
    }

    /** Kanal induk "Berita" menampilkan arsip seluruh artikel terbit. */
    public function isArchive(): bool
    {
        return $this->slug === 'berita';
    }
}
