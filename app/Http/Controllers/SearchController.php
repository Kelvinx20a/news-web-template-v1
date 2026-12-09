<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Channel;
use App\Services\ArticleLocalizer;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, ArticleLocalizer $localizer)
    {
        $term = trim($request->string('q')->toString());
        $channelSlug = $request->string('kanal')->toString();
        $range = $request->string('rentang')->toString();
        $sort = $request->string('urut')->toString();
        $pilihan = strtolower(trim($request->string('pilihan')->toString()));

        $query = Article::with(['channel', 'author', 'coverMedia'])
            ->withLocaleTranslations()
            ->published();

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('title', 'like', $like)
                    ->orWhere('deck', 'like', $like)
                    ->orWhere('body_text', 'like', $like)
                    ->orWhereHas('translations', fn ($q) => $q
                        ->where('title', 'like', $like)
                        ->orWhere('deck', 'like', $like)
                        ->orWhere('body_text', 'like', $like));
            });
        }

        if ($channelSlug !== '') {
            $query->whereHas('channel', fn ($q) => $q->where('slug', $channelSlug));
        }
        if ($request->boolean('lensa')) {
            $query->where('show_in_lensa', true);
        }
        if ($pilihan === 'editor') {
            $query->where('is_editors_pick', true);
        }

        $ranges = [
            '24j' => 1, '7h' => 7, '30h' => 30, 'tahun' => 365,
        ];
        if (isset($ranges[$range])) {
            $query->where('published_at', '>=', now()->subDays($ranges[$range]));
        }

        match ($sort) {
            'terlama' => $query->oldest('published_at'),
            'terpopuler' => $query->orderByDesc('views_total'),
            default => $query->latest('published_at'),
        };

        return view('search.show', [
            'articles' => $query->paginate(12)->withQueryString()
                ->through(fn (Article $article) => $localizer->localize($article)),
            'channels' => Channel::where('is_active', true)->orderBy('sort_order')->get(),
            'term' => $term,
            'filters' => ['kanal' => $channelSlug, 'rentang' => $range, 'urut' => $sort, 'pilihan' => $pilihan],
        ]);
    }
}
