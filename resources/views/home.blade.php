@extends('layouts.app')

@section('content')
<div class="site-wrap py-6">
    @if($breakingItems->isNotEmpty())
        <div
            class="breaking"
            x-data="breakingTicker(@js($breakingItems->map(fn ($item) => [
                'title' => $item['title'],
                'url' => $item['url'],
                'meta' => $item['meta'],
            ])->values()->all()))"
            @mouseenter="hold(true)"
            @mouseleave="hold(false)"
        >
            <span class="breaking-label"><i class="breaking-dot" aria-hidden="true"></i>{{ __('Breaking News') }}</span>
            <a class="breaking-viewport" :href="current.url" :aria-label="current.title">
                <template x-for="(item, i) in [current]" :key="index">
                    <span class="breaking-track" :class="{ 'is-paused': paused || hover }">
                        <span class="breaking-run-text" x-text="item.title || ''"></span>
                        <span class="breaking-run-text" aria-hidden="true" x-text="item.title || ''"></span>
                    </span>
                </template>
            </a>
            <span class="breaking-meta" x-text="current.meta || ''"></span>
            <button
                class="breaking-pause"
                type="button"
                @click="toggle()"
                :aria-label="paused ? '{{ __('Lanjutkan') }}' : '{{ __('Jeda') }}'"
                :title="paused ? '{{ __('Lanjutkan') }}' : '{{ __('Jeda') }}'"
            >
                <svg x-show="!paused" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                <svg x-show="paused" x-cloak viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 5 11 7-11 7V5Z"/></svg>
            </button>
        </div>
    @endif

    <section class="home-grid">
        <article class="hero-story">
            <p class="kicker">
                {{ $featured ? mb_strtoupper($labels->channel($featured->channel)) : mb_strtoupper(__('Berita')) }}
                <span>{{ __('Fokus Utama') }}</span>
            </p>
            <h1>
                @if($featured)
                    <a href="{{ route('article.show', $featured->slug) }}">{{ $featured->title }}</a>
                @else
                    <span>{{ __('Belum ada berita.') }}</span>
                @endif
            </h1>
            <p class="hero-deck">@if($featured){{ $featured->summary(180) }}@endif</p>
            <p class="meta">
                {{ __('Oleh') }} {{ $featured?->author?->name ?? 'Hendra Kusuma' }} &nbsp;&middot;&nbsp; {{ $featured?->published_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y') }} &nbsp;&middot;&nbsp; {{ $featured?->read_minutes ?? 4 }} {{ __('menit baca') }}
            </p>
            @if($featured)
                <div class="hero-image"><x-article-cover :article="$featured" /></div>
            @else
                <div class="hero-image"></div>
            @endif
            <p class="caption">Gedung pertemuan dan suasana laporan utama KRONIKA.</p>
            <div class="support-grid">
                @foreach($supporting as $item)
                    <div>
                        <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                        <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <p class="story-summary">{{ $item->summary(90) }}</p>
                    </div>
                @endforeach
            </div>
        </article>

        <aside class="latest">
            <div class="section-head">
                <h2>{{ __('Terbaru') }}</h2>
                <a href="{{ route('channel.show', 'berita') }}">{{ __('Lihat Semua Indeks') }} &rarr;</a>
            </div>
            @forelse($latest as $item)
                <div class="latest-item">
                    <p class="meta"><span class="latest-time">{{ $item->published_at?->format('H:i') }}</span> &nbsp; {{ $labels->channel($item->channel) }}</p>
                    <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                </div>
            @empty
                <p class="meta">{{ __('Belum ada berita.') }}</p>
            @endforelse
            <div class="verified">
                <b>&#9673; RUANG BERITA TERVERIFIKASI</b>
                <p>Pembaruan berita dipantau 24 jam nonstop oleh meja redaksi nasional.</p>
            </div>
        </aside>
    </section>

    <section class="content-section">
        <div class="section-head">
            <h2>{{ __('Pilihan Editor') }}</h2>
            <a href="{{ route('channel.show', 'berita').'?urut=terpopuler' }}">{{ __('Kurasi Laporan Mendalam Pekan Ini') }}</a>
        </div>
        <div class="editor-grid">
            @foreach($editors as $item)
                <article class="editor-card">
                    <div class="photo photo-{{ ($loop->iteration % 3) + 1 }}"><x-article-cover :article="$item" /></div>
                    <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                    <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    <p class="story-summary">{{ $item->summary(100) }}</p>
                    <div class="meta">
                        {{ $item->author->name }}
                        <span>{{ $item->read_minutes }} {{ __('menit baca') }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if($featuredVideos->isNotEmpty())
        @php($leadVideo = $featuredVideos->first())
        <section class="content-section">
            <div class="section-head">
                <h2>Video &amp; Siaran Langsung</h2>
                <a href="{{ route('video.index') }}">Lihat semua video &rarr;</a>
            </div>
            <div class="video-home">
                <article class="video-feature">
                    <a class="video-thumb" href="{{ route('video.show', $leadVideo->slug) }}">
                        @if($leadVideo->poster_url)<img src="{{ $leadVideo->poster_url }}" alt="{{ $leadVideo->title }}" loading="lazy">@endif
                        <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                    </a>
                    <p class="kicker">{{ $leadVideo->category?->name ?: 'Video' }}</p>
                    <h3><a href="{{ route('video.show', $leadVideo->slug) }}">{{ $leadVideo->title }}</a></h3>
                    <p class="meta">{{ $leadVideo->source_label }}</p>
                </article>
                <div class="video-home-side">
                    @foreach($featuredVideos->where('id', '!=', $leadVideo->id)->take(2) as $video)
                        <a class="video-small" href="{{ route('video.show', $video->slug) }}">
                            <span class="video-small-thumb">
                                @if($video->poster_url)<img src="{{ $video->poster_url }}" alt="{{ $video->title }}" loading="lazy">@endif
                            </span>
                            <span class="min-w-0">
                                <strong class="block truncate">{{ $video->title }}</strong>
                                <small class="text-ink-soft">{{ $video->category?->name ?: $video->source_label }}</small>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ad-slot type="in-feed banner" />

    <section class="lower-grid">
        <div>
            <div class="section-head">
                <h2>NASIONAL &amp; POLITIK</h2>
                <a href="{{ route('channel.show', 'nasional') }}">{{ __('Kanal Nasional') }} &rarr;</a>
            </div>
            <div class="news-list">
                @foreach($national as $item)
                    <article>
                        <div>
                            <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                            <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                            <p>{{ $item->read_minutes }} {{ __('menit baca') }}</p>
                        </div>
                        <div class="thumb"><x-article-cover :article="$item" /></div>
                    </article>
                @endforeach
            </div>

            <div class="opinion-box">
                <div class="section-head">
                    <h2>KOLOM OPINI &amp; ESAI</h2>
                    <a href="{{ route('channel.show', 'opini') }}">{{ __('Semua Esai') }} &rarr;</a>
                </div>
                <div class="opinion-grid">
                    @foreach($opinions as $item)
                        <article>
                            <p class="kicker">PERSPEKTIF DIGITAL</p>
                            <h3>&ldquo;{{ $item->title }}&rdquo;</h3>
                            <p>{{ $item->author->name }}<br />Peneliti dan kolumnis KRONIKA</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>

        <aside class="popular">
            <div class="section-head">
                <h2>TERPOPULER HARI INI</h2>
            </div>
            @foreach($popular as $item)
                <div class="rank">
                    <strong @class(['is-top' => $loop->first])>{{ $loop->iteration }}</strong>
                    <div>
                        <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <p>{{ $item->views_total }} kali dibaca</p>
                    </div>
                </div>
            @endforeach
            <x-ad-slot type="rectangle" />
        </aside>
    </section>

    <section class="content-section">
        <div class="section-head">
            <h2>{{ __('Lensa Kronika') }}</h2>
            <a href="{{ route('search').'?lensa=1' }}">{{ __('Jurnalisme Visual Hari Ini') }}</a>
        </div>
        <div class="editor-grid">
            @foreach($lensa as $item)
                <article class="editor-card">
                    <div class="photo photo-{{ ($loop->iteration % 3) + 1 }}"><x-article-cover :article="$item" /></div>
                    <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    <p class="story-summary">{{ $item->summary(100) }}</p>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
