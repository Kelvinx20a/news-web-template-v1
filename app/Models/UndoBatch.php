<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UndoBatch extends Model
{
    protected $fillable = ['token', 'module', 'user_id', 'ids', 'snapshot', 'count'];

    protected $casts = [
        'ids' => 'array',
        'snapshot' => 'array',
        'count' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
