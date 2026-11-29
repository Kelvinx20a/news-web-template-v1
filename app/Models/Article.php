<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Article extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'channel_id', 'author_id', 'owner_id', 'published_by_id', 'title', 'slug',
        'deck', 'excerpt', 'body', 'body_text', 'read_minutes', 'image_url',
        'image_caption', 'keywords', 'status', 'published_at', 'is_featured',
        'is_breaking', 'breaking_order', 'is_editors_pick', 'is_opinion', 'show_in_lensa', 'views_total',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_breaking' => 'boolean',
        'breaking_order' => 'integer',
        'is_editors_pick' => 'boolean',
        'is_opinion' => 'boolean',
        'show_in_lensa' => 'boolean',
    ];

    /**
     * Potongan teks isi artikel untuk kartu. Memakai body_text yang sudah
     * diterjemahkan bila tersedia, jadi tidak perlu deck/excerpt terpisah.
     */
    public function summary(int $limit = 120): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) ($this->body_text ?: strip_tags((string) $this->body))));

        return Str::limit($text, $limit);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function scopeBreakingOrdered($query)
    {
        return $query->where('is_breaking', true)
            ->orderByRaw('CASE WHEN breaking_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('breaking_order')
            ->latest('published_at');
    }

    /** Eager load terjemahan yang siap tayang untuk locale aktif (abaikan untuk ID). */
    public function scopeWithLocaleTranslations($query)
    {
        $locale = app()->getLocale();
        if ($locale === config('kronika.default_locale')) return $query;

        return $query->with([
            'translations' => fn ($q) => $q->where('locale', $locale)->where('is_ready', true),
        ]);
    }

    /**
     * Batasi daftar artikel sesuai ruang kerja pengguna.
     * - Admin/editor internal: semua artikel.
     * - Author internal: artikel pribadinya.
     * - Akun eksternal (role editor): hanya artikel miliknya.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isExternal()) {
            return $query->where('owner_id', $user->id);
        }

        if ($user->isAuthor()) {
            $authorId = $user->author?->id;

            return $query->where(function ($q) use ($user, $authorId) {
                $q->where('owner_id', $user->id);
                if ($authorId) {
                    $q->orWhere('author_id', $authorId);
                }
            });
        }

        return $query;
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function publishedBy()
    {
        return $this->belongsTo(User::class, 'published_by_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function translations()
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class)->orderBy('sort_order')->orderBy('id');
    }

    public function imageMedia()
    {
        return $this->media()->where('type', 'image');
    }

    public function coverMedia()
    {
        return $this->hasOne(Media::class)->where('type', 'image')->where('is_cover', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getCoverUrlAttribute(): ?string
    {
        $cover = $this->relationLoaded('coverMedia') ? $this->coverMedia : $this->coverMedia()->first();

        return $cover?->url ?: $this->image_url;
    }
}
