<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleTranslation extends Model
{
    protected $fillable = [
        'article_id', 'locale', 'title', 'deck', 'excerpt',
        'body', 'body_text', 'is_ready',
    ];

    protected $casts = [
        'is_ready' => 'boolean',
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
