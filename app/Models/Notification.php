<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['user_id', 'activity_log_id', 'type', 'title', 'message', 'data', 'read_at'];
    protected $casts = ['data' => 'array', 'read_at' => 'datetime'];
    public function scopeUnread($query) { return $query->whereNull('read_at'); }

    public function activity()
    {
        return $this->belongsTo(ActivityLog::class, 'activity_log_id');
    }

    /**
     * Notifikasi global hanya untuk akun internal. Akun eksternal hanya
     * menerima notifikasi atas aktivitas di ruangnya sendiri.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isExternal()) {
            return $query->where('user_id', $user->id);
        }

        return $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }
}
