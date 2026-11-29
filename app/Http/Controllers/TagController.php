<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Tag;
use App\Services\ArticleLocalizer;
use App\Services\DbLabelLocalizer;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function show(string $slug, Request $request, ArticleLocalizer $localizer, DbLabelLocalizer $labels)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $sort = $request->string('urut')->toString();

        $query = $tag->articles()
            ->with(['channel', 'author', 'coverMedia'])
            ->withLocaleTranslations()
            ->published();
        $sort === 'terlama' ? $query->oldest('published_at') : $query->latest('published_at');

        return view('channel.show', [
            'channel' => (object) [
                'name' => '#'.$labels->tag($tag),
                'description' => __('Semua artikel yang menandai topik ini.'),
            ],
            'articles' => $query->paginate(10)->withQueryString()
                ->through(fn (Article $article) => $localizer->localize($article)),
        ]);
    }
}
