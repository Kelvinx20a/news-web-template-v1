<?php

namespace App\Models;

use App\Enums\Role;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public const ACCOUNT_INTERNAL = 'internal';

    public const ACCOUNT_EXTERNAL = 'external';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public function author()
    {
        return $this->hasOne(Author::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'owner_id');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'role',
        'account_type',
        'organization_name',
        'is_active',
        'must_change_password',
        'last_login_at',
    ];

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }
        $url = \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return mb_strtoupper(collect($parts)->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));
    }

    public function isInternal(): bool
    {
        return $this->account_type !== self::ACCOUNT_EXTERNAL;
    }

    public function isExternal(): bool
    {
        return $this->account_type === self::ACCOUNT_EXTERNAL;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    public function isEditor(): bool
    {
        return $this->role === Role::EDITOR;
    }

    public function isAuthor(): bool
    {
        return $this->role === Role::AUTHOR;
    }

    /**
     * Hanya admin/editor internal yang boleh menghapus artikel.
     * Author internal dan seluruh akun eksternal tidak boleh.
     */
    public function canDeleteArticles(): bool
    {
        return $this->isInternal() && in_array($this->role, [Role::ADMIN, Role::EDITOR], true);
    }

    /**
     * Status yang boleh dipilih saat menyimpan artikel.
     */
    public function allowedArticleStatuses(): array
    {
        if ($this->role === Role::AUTHOR) {
            return ['draft', 'review', 'published'];
        }

        return ['draft', 'review', 'published', 'archived'];
    }

    public function canManageGlobalContent(): bool
    {
        return $this->isInternal() && in_array($this->role, [Role::ADMIN, Role::EDITOR], true);
    }

    /**
     * Breaking news dapat diatur oleh seluruh redaksi internal:
     * admin, editor internal, dan author internal.
     */
    public function canManageBreakingNews(): bool
    {
        return $this->isInternal() && in_array($this->role, [Role::ADMIN, Role::EDITOR, Role::AUTHOR], true);
    }

    public function isActiveEditorialAccount(): bool
    {
        return $this->is_active && in_array($this->role, [Role::ADMIN, Role::EDITOR, Role::AUTHOR], true);
    }

    public function displayRole(): string
    {
        if ($this->isExternal()) {
            return 'Editor Eksternal';
        }

        return $this->role->label();
    }

    public function accountWorkspace(): string
    {
        return $this->organization_name ?: 'Ruang '.$this->name;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
