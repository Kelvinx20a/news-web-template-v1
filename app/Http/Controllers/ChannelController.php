<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Channel;
use App\Services\ArticleLocalizer;
use App\Services\DbLabelLocalizer;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function show(string $slug, Request $request, ArticleLocalizer $localizer, DbLabelLocalizer $labels)
    {
        $channel = Channel::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $sort = $request->string('urut')->toString();

        $query = $channel->isArchive()
            ? Article::query()
            : $channel->articles();

        $query->with(['channel', 'author', 'coverMedia'])
            ->withLocaleTranslations()
            ->published();

        $sort === 'terlama' ? $query->oldest('published_at') : $query->latest('published_at');

        return view('channel.show', [
            'channel' => $channel,
            'channelLabel' => $labels->channel($channel),
            'articles' => $query->paginate(10)->withQueryString()
                ->through(fn (Article $article) => $localizer->localize($article)),
            'archive' => $channel->isArchive(),
        ]);
    }
}
