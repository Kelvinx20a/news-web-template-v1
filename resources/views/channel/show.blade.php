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
                    <article data-reveal>
                        <div>
                            <p class="kicker">{{ $labels->channel($article->channel) }}</p>
                            <h2><a href="{{ route('article.show', $article->slug) }}">{{ $article->title }}</a></h2>
                            <p class="excerpt story-summary">{{ $article->summary(140) }}</p>
                            <p class="meta">{{ __('Oleh') }} {{ $article->author?->name }} &middot; {{ $article->published_at?->translatedFormat('d F Y') }} &middot; {{ $article->read_minutes }} {{ __('menit baca') }}</p>
                        </div>
                        <div class="thumb"><x-article-cover :article="$article" /></div>
                    </article>
                    @if($loop->iteration === 3)
                        <x-ad-slot type="inline" />
                    @endif
                @empty
                    <p class="meta" style="padding: 2rem 0">{{ __('Belum ada artikel di kategori ini.') }}</p>
                @endforelse
            </div>
            <div class="mt-6">{{ $articles->links() }}</div>
        </main>

        <aside class="channel-aside">
            <div class="aside-card">
                <p class="kicker">{{ __('Tentang Kategori') }}</p>
                <h2>{{ $channelLabel ?? $channel->name }}</h2>
                <p>{{ $channel->description ?: __('Liputan mendalam, analisis, dan berita terbaru dari redaksi KRONIKA.') }}</p>
            </div>
            @if(\Illuminate\Support\Facades\Schema::hasTable('channels'))
                <div class="aside-card">
                    <div class="section-head">
                        <h2>{{ __('Jelajahi Arsip') }}</h2>
                    </div>
                    <nav class="aside-links" aria-label="{{ __('Kategori lainnya') }}">
                        @foreach(\App\Models\Channel::where('is_active', true)->orderBy('sort_order')->take(6)->get() as $otherChannel)
                            <a href="{{ route('channel.show', $otherChannel->slug) }}">{{ $labels->channel($otherChannel) }} <span aria-hidden="true">&rarr;</span></a>
                        @endforeach
                    </nav>
                </div>
            @endif
            <x-ad-slot type="halfpage" />
        </aside>
    </div>
</div>
@endsection
