<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleLocalizer;

class ArticleController extends Controller
{
    public function show(string $slug, ArticleLocalizer $localizer)
    {
        $article = Article::with(['channel', 'author', 'tags', 'media', 'coverMedia'])
            ->withLocaleTranslations()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Article::with(['channel', 'author', 'coverMedia'])
            ->withLocaleTranslations()
            ->published()
            ->where('id', '!=', $article->id)
            ->where('channel_id', $article->channel_id)
            ->latest('published_at')
            ->take(3)
            ->get();

        $popular = Article::with(['channel', 'coverMedia'])
            ->withLocaleTranslations()
            ->published()
            ->where('channel_id', $article->channel_id)
            ->where('id', '!=', $article->id)
            ->orderByDesc('views_total')
            ->take(5)
            ->get();

        $localized = $localizer->localize($article);

        // Hitung satu kali per sesi per artikel, tanpa menyentuh updated_at.
        $viewed = (array) session('viewed_articles', []);
        if (!in_array($article->id, $viewed, true)) {
            Article::whereKey($article->id)->toBase()->increment('views_total');
            $viewed[] = $article->id;
            session(['viewed_articles' => array_slice($viewed, -60)]);
            $localized->views_total = (int) $localized->views_total + 1;
        }

        return view('article.show', [
            'article' => $localized,
            'title' => $localized->title,
            'related' => $localizer->collection($related),
            'popular' => $localizer->collection($popular),
        ]);
    }
}
