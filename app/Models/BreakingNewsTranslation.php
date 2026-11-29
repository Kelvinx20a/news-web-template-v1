<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BreakingNewsTranslation extends Model
{
    protected $fillable = ['breaking_news_id', 'locale', 'title', 'is_ready'];

    protected $casts = [
        'is_ready' => 'boolean',
    ];

    public function item()
    {
        return $this->belongsTo(BreakingNews::class, 'breaking_news_id');
    }
}
