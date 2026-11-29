<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'actor_name', 'actor_role', 'account_type', 'action',
        'subject_type', 'subject_id', 'subject_label', 'description',
        'old_values', 'new_values', 'changed_fields', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function notification()
    {
        return $this->hasOne(Notification::class);
    }

    public function getChangedFieldsCountAttribute(): int
    {
        return count($this->changed_fields ?? []);
    }
}
