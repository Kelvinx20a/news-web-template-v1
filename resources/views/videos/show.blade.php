@extends('layouts.app')

@section('content')
<div class="site-wrap py-6">
    <div class="section-head">
        <h1 class="font-serif text-3xl font-bold text-ink">{{ $video->title }}</h1>
        <a href="{{ route('video.index') }}">Semua video &rarr;</a>
    </div>

    <div class="video-watch mt-5">
        <div>
            @if($video->embed_url)
                <div class="video-player">
                    <iframe src="{{ $video->embed_url }}" title="{{ $video->title }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            @else
                <p class="meta">Sumber video belum tersedia.</p>
            @endif
        </div>
        <aside class="video-info">
            <div class="flex flex-wrap items-center gap-2">
                @if($video->category)<span class="kicker">{{ $video->category->name }}</span>@endif
                <span class="kicker">{{ $video->source_label }}</span>
            </div>
            <p class="meta mt-3">Diterbitkan {{ $video->publishedLabel() }}</p>
            @if($video->description)<p class="mt-3 text-sm leading-6 text-ink-soft">{{ $video->localized_description }}</p>@endif
            @if($video->youtube_url)
                <p class="meta mt-3"><a href="{{ $video->youtube_url }}" target="_blank" rel="noopener noreferrer">Tonton di YouTube &rarr;</a></p>
            @endif
        </aside>
    </div>

    @if($related->isNotEmpty())
        <section class="mt-10">
            <div class="section-head"><h2>Video Lainnya</h2></div>
            <div class="video-grid mt-4">
                @foreach($related as $item)
                    <article class="video-card">
                        <a class="video-thumb" href="{{ route('video.show', $item->slug) }}">
                            @if($item->poster_url)<img src="{{ $item->poster_url }}" alt="{{ $item->title }}" loading="lazy">@endif
                            <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                        </a>
                        <p class="kicker">{{ $item->category?->name ?: $item->source_label }}</p>
                        <h3><a href="{{ route('video.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
