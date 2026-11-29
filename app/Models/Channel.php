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

    /** Kanal induk "Berita" menampilkan arsip seluruh artikel terbit. */
    public function isArchive(): bool
    {
        return $this->slug === 'berita';
    }
}
