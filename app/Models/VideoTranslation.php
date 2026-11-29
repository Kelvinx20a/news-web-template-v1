<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoTranslation extends Model
{
    protected $fillable = ['video_id', 'locale', 'description', 'is_ready'];

    protected $casts = [
        'is_ready' => 'boolean',
    ];

    public function video()
    {
        return $this->belongsTo(Video::class);
    }
}
