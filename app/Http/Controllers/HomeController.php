<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\Video;
use App\Services\ArticleLocalizer;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(ArticleLocalizer $localizer)
    {
        $data = [
            'breakingItems' => collect(), 'featured' => null, 'supporting' => collect(),
            'latest' => collect(), 'editors' => collect(), 'national' => collect(),
            'popular' => collect(), 'opinions' => collect(), 'lensa' => collect(),
            'featuredVideos' => collect(),
        ];

        if (Schema::hasTable('breaking_news')) {
            $data['breakingItems'] = BreakingNews::ordered()
                ->get()
                ->map(fn (BreakingNews $item) => [
                    'title' => $item->localized_title,
                    'url' => $item->url,
                    'meta' => $item->host(),
                ])
                ->values();
        }

        if (Schema::hasTable('articles')) {
            $published = Article::with(['channel', 'author', 'coverMedia'])
                ->withLocaleTranslations()
                ->published();
            $featured = (clone $published)->where('is_featured', true)->latest('published_at')->first();
            $data = array_merge($data, [
                'featured' => $localizer->localize($featured ?: (clone $published)->latest('published_at')->first() ?? new Article),
                'supporting' => $localizer->collection((clone $published)->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))->latest('published_at')->take(2)->get()),
                'latest' => $localizer->collection((clone $published)->latest('published_at')->take(6)->get()),
                'editors' => $localizer->collection((clone $published)->where('is_editors_pick', true)->latest('published_at')->take(3)->get()),
                'national' => $localizer->collection((clone $published)->whereHas('channel', fn ($q) => $q->whereIn('slug', ['nasional', 'politik']))->latest('published_at')->take(4)->get()),
                'popular' => $localizer->collection((clone $published)->orderByDesc('views_total')->take(5)->get()),
                'opinions' => $localizer->collection((clone $published)->where('is_opinion', true)->latest('published_at')->take(2)->get()),
                'lensa' => $localizer->collection((clone $published)->where('show_in_lensa', true)->latest('published_at')->take(3)->get()),
            ]);
            $data['featured'] = $data['featured']->exists ? $data['featured'] : null;
        }

        if (Schema::hasTable('videos')) {
            $data['featuredVideos'] = Video::active()->ordered()->with('category')->take(3)->get();
        }

        return view('home', $data);
    }
}
