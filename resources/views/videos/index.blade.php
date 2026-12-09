@extends('layouts.app')

@section('content')
<div class="site-wrap py-8">
    <p class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Beranda') }}</a> / {{ __('Video') }}
    </p>

    <header class="channel-heading">
        <p class="kicker">KRONIKA VISUAL</p>
        <h1>Video &amp; Siaran Langsung</h1>
        <p>{{ __('Arsip video dan siaran dari redaksi KRONIKA dalam satu tempat.') }}</p>
    </header>

    <div class="video-toolbar">
        <nav class="video-filters" aria-label="{{ __('Filter kategori video') }}">
            <a class="video-filter {{ request('kategori') ? '' : 'is-active' }}" href="{{ route('video.index') }}">{{ __('Semua') }}</a>
            @foreach($categories as $category)
                <a class="video-filter {{ request('kategori') === $category->slug ? 'is-active' : '' }}" href="{{ route('video.index', ['kategori' => $category->slug]) }}">{{ $category->name }}</a>
            @endforeach
        </nav>
        <span class="meta">{{ $videos->total() }} {{ __('video') }}</span>
    </div>

    <section class="section" style="margin-top: 1.5rem">
        <div class="video-grid">
            @forelse($videos as $video)
                <article class="video-card" data-reveal>
                    <a class="video-thumb" href="{{ route('video.show', $video->slug) }}">
                        @if($video->poster_url)<img src="{{ $video->poster_url }}" alt="{{ $video->title }}" loading="lazy">@endif
                        <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                    </a>
                    <p class="kicker">{{ $video->category?->name ?: __('Video') }}</p>
                    <h3><a href="{{ route('video.show', $video->slug) }}">{{ $video->title }}</a></h3>
                    <p class="meta">{{ $video->source_label }} &middot; {{ $video->publishedLabel() }}</p>
                </article>
                @if($loop->iteration === 6)
                    <x-ad-slot type="inline" />
                @endif
            @empty
                <p class="meta">{{ __('Belum ada video pada kategori ini.') }}</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $videos->links() }}</div>
    </section>
</div>
@endsection
