<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Collection;

/**
 * Mengembalikan versi artikel yang sudah diterjemahkan untuk locale aktif.
 * Artikel asli tidak diubah, sehingga panel admin selalu menyunting konten canonical.
 */
class ArticleLocalizer
{
    /** @var array<int, Article> */
    private array $cache = [];

    public function localize(Article $article): Article
    {
        $locale = app()->getLocale();
        if ($locale === config('kronika.default_locale')) {
            return $article;
        }

        $key = spl_object_id($article).':'.$locale;
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $translation = $article->relationLoaded('translations')
            ? $article->translations->first(fn ($item) => $item->locale === $locale && $item->is_ready)
            : $article->translations()->where('locale', $locale)->where('is_ready', true)->first();

        if (! $translation) {
            return $this->cache[$key] = $article;
        }

        $body = $translation->body ?: $article->body;
        $copy = clone $article;
        $copy->setAttribute('title', $translation->title ?: $article->title);
        $copy->setAttribute('deck', $translation->deck ?: $article->deck);
        $copy->setAttribute('excerpt', $translation->excerpt ?: $article->excerpt);
        $copy->setAttribute('body', $body);
        $copy->setAttribute('body_text', $translation->body_text ?: strip_tags((string) $body));
        $copy->setAttribute('translation_locale', $locale);

        return $this->cache[$key] = $copy;
    }

    /**
     * @template T of Article
     * @param iterable<T> $articles
     * @return Collection<int, Article>
     */
    public function collection(iterable $articles): Collection
    {
        return collect($articles)->map(fn (Article $article) => $this->localize($article));
    }
}
