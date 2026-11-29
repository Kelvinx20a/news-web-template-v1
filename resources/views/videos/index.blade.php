@extends('layouts.app')

@section('content')
<div class="site-wrap py-6">
    <div class="section-head">
        <h1 class="font-serif text-3xl font-bold text-ink">Video &amp; Siaran Langsung</h1>
        <a href="{{ route('home') }}">Kembali ke beranda &rarr;</a>
    </div>
    <p class="mt-2 max-w-3xl text-sm leading-6 text-ink-soft">Arsip video YouTube dari redaksi KRONIKA dalam satu tempat.</p>

    <section class="mt-10">
        <div class="section-head"><h2>Semua Video</h2></div>
        <div class="mt-4 flex flex-wrap gap-2">
            <a class="video-filter {{ request('kategori') ? '' : 'is-active' }}" href="{{ route('video.index') }}">Semua</a>
            @foreach($categories as $category)
                <a class="video-filter {{ request('kategori') === $category->slug ? 'is-active' : '' }}" href="{{ route('video.index', ['kategori' => $category->slug]) }}">{{ $category->name }}</a>
            @endforeach
        </div>
        <div class="video-grid mt-5">
            @forelse($videos as $video)
                <article class="video-card">
                    <a class="video-thumb" href="{{ route('video.show', $video->slug) }}">
                        @if($video->poster_url)<img src="{{ $video->poster_url }}" alt="{{ $video->title }}" loading="lazy">@endif
                        <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                    </a>
                    <p class="kicker">{{ $video->category?->name ?: 'Video' }}</p>
                    <h3><a href="{{ route('video.show', $video->slug) }}">{{ $video->title }}</a></h3>
                    <p class="meta">{{ $video->source_label }} &middot; {{ $video->publishedLabel() }}</p>
                </article>
            @empty
                <p class="meta">Belum ada video pada kategori ini.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $videos->links() }}</div>
    </section>
</div>
@endsection
