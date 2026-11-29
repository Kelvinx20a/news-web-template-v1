@extends('layouts.app')

@section('content')
<div class="site-wrap py-8">
    <p class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Beranda') }}</a> / {{ $channelLabel ?? $channel->name }}
    </p>

    <header class="channel-heading">
        <p class="kicker">DESK KRONIKA</p>
        <h1>{{ $channelLabel ?? $channel->name }}</h1>
        <p>{{ $channel->description ?: __('Liputan mendalam, analisis, dan berita terbaru dari redaksi KRONIKA.') }}</p>
    </header>

    <div class="channel-layout">
        <main>
            <div class="section-head">
                <h2>{{ $archive ?? false ? __('Arsip Seluruh Berita') : __('Arsip :name', ['name' => $channelLabel ?? $channel->name]) }}</h2>
                <span class="meta">{{ $articles->total() }} {{ __('artikel') }}</span>
            </div>
            <div>
                @forelse($articles as $article)
                    <article>
                        <div>
                            <p class="kicker">{{ $labels->channel($article->channel) }}</p>
                            <h2><a href="{{ route('article.show', $article->slug) }}">{{ $article->title }}</a></h2>
                            <p class="excerpt story-summary">{{ $article->summary(120) }}</p>
                            <p class="meta">{{ __('Oleh') }} {{ $article->author->name }} &middot; {{ $article->read_minutes }} {{ __('menit baca') }}</p>
                        </div>
                        <div class="thumb"><x-article-cover :article="$article" /></div>
                    </article>
                @empty
                    <p class="py-12 text-sm text-ink-soft">{{ __('Belum ada artikel di kanal ini.') }}</p>
                @endforelse
            </div>
            <div class="mt-6">{{ $articles->links() }}</div>
        </main>

        <aside>
            <div class="section-head">
                <h2>{{ __('Terpopuler di Kanal Ini') }}</h2>
            </div>
            <x-ad-slot type="rectangle" />
        </aside>
    </div>
</div>
@endsection
