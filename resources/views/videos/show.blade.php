@extends('layouts.app')

@section('content')
<div class="site-wrap py-8">
    <p class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Beranda') }}</a> /
        <a href="{{ route('video.index') }}">{{ __('Video') }}</a> /
        {{ $video->title }}
    </p>

    <header class="channel-heading">
        <p class="kicker">{{ $video->category?->name ?: __('KRONIKA VISUAL') }}</p>
        <h1>{{ $video->title }}</h1>
        <p class="meta">{{ $video->source_label }} &middot; {{ $video->publishedLabel() }}</p>
    </header>

    <div class="video-watch">
        <div>
            @if($video->embed_url)
                <div class="video-player">
                    <iframe src="{{ $video->embed_url }}" title="{{ $video->title }}" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                </div>
                <p class="video-watch-fallback">
                    <span>{{ __('Pemutar tidak muncul?') }}</span>
                    <a href="{{ $video->youtube_url }}" target="_blank" rel="noopener noreferrer">{{ __('Tonton di YouTube') }} <span aria-hidden="true">&rarr;</span></a>
                </p>
            @else
                <div class="video-player video-player--empty">
                    <p class="meta">{{ __('Sumber video belum tersedia.') }}</p>
                </div>
            @endif
        </div>

        <aside class="video-info">
            <p class="kicker">{{ __('Tentang Video') }}</p>
            <h2>{{ $video->title }}</h2>
            <p class="meta">{{ __('Diterbitkan') }} {{ $video->publishedLabel() }}</p>
            @if($video->description)
                <p class="video-description">{{ $video->localized_description }}</p>
            @endif
            @if($video->youtube_url)
                <a class="video-source" href="{{ $video->youtube_url }}" target="_blank" rel="noopener noreferrer">{{ __('Tonton di YouTube') }} &rarr;</a>
            @endif
        </aside>
    </div>

    @if($related->isNotEmpty())
        <section class="section" style="margin-top: 2.5rem">
            <div class="section-head">
                <h2>{{ __('Video Lainnya') }}</h2>
                <a href="{{ route('video.index') }}">{{ __('Semua video') }} &rarr;</a>
            </div>
            <div class="video-grid">
                @foreach($related as $item)
                    <article class="video-card" data-reveal>
                        <a class="video-thumb" href="{{ route('video.show', $item->slug) }}">
                            @if($item->poster_url)<img src="{{ $item->poster_url }}" alt="{{ $item->title }}" loading="lazy">@endif
                            <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                        </a>
                        <p class="kicker">{{ $item->category?->name ?: $item->source_label }}</p>
                        <h3><a href="{{ route('video.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <p class="meta">{{ $item->source_label }} &middot; {{ $item->publishedLabel() }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
