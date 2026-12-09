@extends('layouts.app')

@section('content')
@php
    $heroSlides = collect([$featured])
        ->filter(fn ($item) => $item && $item->slug)
        ->concat($supporting)
        ->values();

    $heroCards = $heroSlides->slice(1, 2)
        ->map(fn ($item, $index) => ['article' => $item, 'index' => $index])
        ->values();
    if ($heroCards->count() < 2) {
        foreach ($latest as $latestItem) {
            if ($heroCards->contains(fn ($card) => $card['article']->id === $latestItem->id)) continue;
            $heroCards->push(['article' => $latestItem, 'index' => null]);
            if ($heroCards->count() >= 2) break;
        }
    }
@endphp

<div class="site-wrap" style="padding-block: clamp(1.25rem, 2.5vw, 1.75rem) 0">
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
        </div>
    @endif

    <section class="home-top">
        @if($heroSlides->isNotEmpty())
            <div
                class="hero-carousel"
                x-data="heroCarousel({ count: {{ $heroSlides->count() }} })"
                @mouseenter="hold(true)"
                @mouseleave="hold(false)"
                @keydown.left.prevent="prev()"
                @keydown.right.prevent="next()"
                @touchstart.passive="touchStart($event)"
                @touchend.passive="touchEnd($event)"
                tabindex="0"
                role="region"
                aria-roledescription="carousel"
                aria-label="{{ __('Berita utama') }}"
            >
                <div class="hero-slides">
                    @foreach($heroSlides as $index => $slide)
                        <article
                            class="hero-slide"
                            :class="{ 'is-active': active === {{ $index }} }"
                            :aria-hidden="active !== {{ $index }}"
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ $index + 1 }} / {{ $heroSlides->count() }}"
                        >
                            <div class="hero-media">
                                <x-article-cover :article="$slide" />
                                <span class="hero-scrim" aria-hidden="true"></span>
                                <span class="hero-badge">
                                    {{ $index === 0 ? __('Fokus Utama') : __('Sorotan') }}
                                </span>
                                <div class="hero-body">
                                    <p class="kicker">{{ $labels->channel($slide->channel) }}</p>
                                    <h2 class="hero-title">
                                        <a href="{{ route('article.show', $slide->slug) }}">{{ $slide->title }}</a>
                                    </h2>
                                    <p class="hero-deck">{{ $slide->summary(170) }}</p>
                                    <p class="hero-meta">
                                        <strong>{{ $slide->author?->name }}</strong>
                                        <span aria-hidden="true">&middot;</span>
                                        <span>{{ $slide->published_at?->translatedFormat('d M Y') }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                        <span>{{ $slide->read_minutes }} {{ __('menit baca') }}</span>
                                    </p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($heroSlides->count() > 1)
                    <button class="hero-arrow is-prev" type="button" @click="prev()" aria-label="{{ __('Berita sebelumnya') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                    </button>
                    <button class="hero-arrow is-next" type="button" @click="next()" aria-label="{{ __('Berita berikutnya') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </button>
                @endif

                <div class="hero-foot">
                    <span class="hero-counter" x-text="`${String(active + 1).padStart(2, '0')} / ${String(total).padStart(2, '0')}`"></span>
                    <div class="hero-dots">
                        @foreach($heroSlides as $index => $slide)
                            <button
                                class="hero-dot"
                                type="button"
                                @click="go({{ $index }})"
                                :class="{ 'is-active': active === {{ $index }} }"
                                :aria-current="active === {{ $index }} ? 'true' : 'false'"
                                aria-label="{{ __('Berita') }} {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                    @if($heroSlides->count() > 1)
                        <span class="hero-hint">{{ __('Arahkan kursor untuk jeda') }} &middot; {{ __('geser atau gunakan panah') }}</span>
                    @endif
                </div>

                @if($heroCards->isNotEmpty())
                    <div class="hero-related" aria-label="{{ __('Artikel lanjutan') }}">
                        @foreach($heroCards as $card)
                            <a
                                class="hero-related-card"
                                href="{{ route('article.show', $card['article']->slug) }}"
                                @if($card['index'] !== null) @click="go({{ $card['index'] }})" @endif
                            >
                                <span class="hero-related-thumb"><x-article-cover :article="$card['article']" /></span>
                                <span class="hero-related-body">
                                    <span class="kicker">{{ $labels->channel($card['article']->channel) }}</span>
                                    <strong>{{ $card['article']->title }}</strong>
                                    <small>{{ $card['article']->read_minutes }} {{ __('menit baca') }}</small>
                                </span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <article class="story-card">
                <div class="story-card__body">
                    <p class="kicker">{{ mb_strtoupper(__('Berita')) }}</p>
                    <h2 class="hero-title">{{ __('Belum ada berita.') }}</h2>
                    <p class="hero-deck">{{ __('Redaksi sedang menyiapkan laporan terbaru untuk Anda.') }}</p>
                </div>
            </article>
        @endif

        <aside class="rail">
            <div class="rail-head">
                <h2>{{ __('Terbaru') }}</h2>
                <a href="{{ route('channel.show', 'berita') }}">{{ __('Indeks') }} &rarr;</a>
            </div>
            <div class="rail-list">
                @forelse($latest as $item)
                    <div class="rail-item">
                        <span class="rail-time">{{ $item->published_at?->format('H:i') }}</span>
                        <div>
                            <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                            <p class="meta">{{ $labels->channel($item->channel) }}</p>
                        </div>
                    </div>
                @empty
                    <p class="meta" style="padding: 1rem 1.15rem">{{ __('Belum ada berita.') }}</p>
                @endforelse
            </div>
            <div class="rail-note">
                <b>&#9673; {{ __('RUANG BERITA TERVERIFIKASI') }}</b>
                <p>{{ __('Pembaruan berita dipantau 24 jam nonstop oleh meja redaksi nasional.') }}</p>
            </div>
        </aside>
    </section>

    <section class="live-tv-section" aria-label="{{ __('Siaran langsung') }}">
        <div class="section-head live-tv-head">
            <span class="live-tv-badge"><span class="live-tv-dot" aria-hidden="true"></span>LIVE</span>
            <h2>{{ __('Siaran Langsung KRONIKA TV') }}</h2>
        </div>
        <div class="live-tv-frame">
            @if(!empty($liveTvEmbed))
                <iframe
                    src="{{ $liveTvEmbed }}"
                    title="{{ __('Siaran langsung KRONIKA TV') }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            @else
                <div class="live-tv-placeholder">
                    <p class="live-tv-placeholder__label">KRONIKA TV</p>
                    <p class="live-tv-placeholder__title">{{ __('Siaran langsung belum tersedia') }}</p>
                    @if(auth()->check() && auth()->user()->canManageGlobalContent())
                        <p class="live-tv-placeholder__hint">{{ __('Siapkan URL embed siaran langsung di pengaturan (KRONIKA_LIVE_TV_EMBED).') }}</p>
                    @else
                        <p class="live-tv-placeholder__hint">{{ __('Nantikan siaran langsung KRONIKA TV.') }}</p>
                    @endif
                </div>
            @endif
        </div>
        <div class="live-tv-ad">
            <x-ad-slot type="leaderboard" :wide="true" />
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <h2>{{ __('Pilihan Editor') }}</h2>
            <a href="{{ route('search', ['pilihan' => 'editor']) }}">{{ __('Kurasi Laporan Pekan Ini') }} &rarr;</a>
        </div>
        <div class="card-grid">
            @forelse($editors as $item)
                <article class="story-card" data-reveal data-reveal-delay="{{ $loop->index % 3 }}">
                    <div class="story-card__media">
                        <x-article-cover :article="$item" />
                    </div>
                    <div class="story-card__body">
                        <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                        <h3 class="story-card__title">
                            <a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a>
                        </h3>
                        <p class="story-card__excerpt story-summary">{{ $item->summary(78) }}</p>
                        <p class="story-card__meta">
                            <span>{{ $item->read_minutes }} {{ __('menit baca') }}</span>
                        </p>
                    </div>
                </article>
            @empty
                <p class="meta">{{ __('Belum ada pilihan editor.') }}</p>
            @endforelse
        </div>
    </section>
</div>

@if($featuredVideos->isNotEmpty())
    <section class="video-band">
        <div class="site-wrap">
            <div class="section-head">
                <h2>Video &amp; Siaran Langsung</h2>
                <a href="{{ route('video.index') }}">{{ __('Lihat semua video') }} &rarr;</a>
            </div>
            <div
                class="video-carousel {{ $featuredVideos->count() > 1 ? '' : 'video-carousel--solo' }}"
                x-data="heroCarousel({ count: {{ $featuredVideos->count() }}, interval: 7000 })"
                @mouseenter="hold(true)"
                @mouseleave="hold(false)"
                @keydown.left.prevent="prev()"
                @keydown.right.prevent="next()"
                @touchstart.passive="touchStart($event)"
                @touchend.passive="touchEnd($event)"
                tabindex="0"
                role="region"
                aria-roledescription="carousel"
                aria-label="{{ __('Video dan siaran langsung') }}"
            >
                @if($featuredVideos->count() > 1)
                    <button class="hero-arrow is-prev" type="button" @click="prev()" aria-label="{{ __('Video sebelumnya') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                    </button>
                    <button class="hero-arrow is-next" type="button" @click="next()" aria-label="{{ __('Video berikutnya') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </button>
                @endif

                <div class="video-stage">
                    <div class="video-slides">
                        @foreach($featuredVideos as $index => $video)
                            <article
                                class="video-slide"
                                :class="{ 'is-active': active === {{ $index }} }"
                                :aria-hidden="active !== {{ $index }}"
                                role="group"
                                aria-roledescription="slide"
                                aria-label="{{ $index + 1 }} / {{ $featuredVideos->count() }}"
                            >
                                <a class="video-feature" href="{{ route('video.show', $video->slug) }}">
                                    <div class="video-feature-media">
                                        @if($video->poster_url)
                                            <img src="{{ $video->poster_url }}" alt="{{ $video->title }}" loading="lazy">
                                        @else
                                            <span class="video-poster-fallback" aria-hidden="true">K</span>
                                        @endif
                                        <span class="video-scrim" aria-hidden="true"></span>
                                        <span class="video-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7V5Z"/></svg></span>
                                        <div class="video-feature-copy">
                                            <p class="kicker">{{ $video->category?->name ?: __('Video') }}</p>
                                            <h3>{{ $video->title }}</h3>
                                            <p class="meta">{{ $video->source_label }} &middot; {{ $video->publishedLabel() }}</p>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>

                    @if($featuredVideos->count() > 1)
                        <aside class="video-playlist" aria-label="{{ __('Daftar video') }}">
                            @foreach($featuredVideos as $index => $video)
                                <a
                                    class="video-playlist-item"
                                    href="{{ route('video.show', $video->slug) }}"
                                    @click="go({{ $index }})"
                                    :class="{ 'is-active': active === {{ $index }} }"
                                >
                                    <span class="video-playlist-thumb">
                                        @if($video->poster_url)
                                            <img src="{{ $video->poster_url }}" alt="{{ $video->title }}" loading="lazy">
                                        @else
                                            <span class="video-poster-fallback" aria-hidden="true">K</span>
                                        @endif
                                    </span>
                                    <span class="video-playlist-copy">
                                        <strong>{{ $video->title }}</strong>
                                        <small>{{ $video->category?->name ?: $video->source_label }} &middot; {{ $video->publishedLabel() }}</small>
                                    </span>
                                    <span class="video-playlist-index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                </a>
                            @endforeach
                        </aside>
                    @endif
                </div>

                <div class="video-foot">
                    <span class="hero-counter" x-text="`${String(active + 1).padStart(2, '0')} / ${String(total).padStart(2, '0')}`"></span>
                    <div class="hero-dots">
                        @foreach($featuredVideos as $index => $video)
                            <button
                                class="hero-dot"
                                type="button"
                                @click="go({{ $index }})"
                                :class="{ 'is-active': active === {{ $index }} }"
                                :aria-current="active === {{ $index }} ? 'true' : 'false'"
                                aria-label="{{ __('Video') }} {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                    <span class="hero-hint">{{ __('Geser atau gunakan panah') }}</span>
                </div>
            </div>
        </div>
    </section>
@endif

<div class="site-wrap" style="padding-top: clamp(1.5rem, 3vw, 2rem)">
    <x-ad-slot type="inline" />

    @php
        $sectionMap = $categorySections->keyBy(fn ($section) => $section['channel']->slug);
        $specialSectionSlugs = ['ekonomi-bisnis', 'politik', 'internasional', 'teknologi', 'olahraga'];
    @endphp

    @foreach(['ekonomi-bisnis', 'politik'] as $sectionSlug)
        @if($sectionMap->has($sectionSlug))
            @include('home.sections.'.$sectionMap[$sectionSlug]['layout'], ['section' => $sectionMap[$sectionSlug]])
        @endif
    @endforeach

    <section class="lower-grid">
        <div>
            <div class="section-head">
                <h2>NASIONAL</h2>
                <a href="{{ route('channel.show', 'nasional') }}">{{ __('Kategori Nasional') }} &rarr;</a>
            </div>
            <div class="card-grid national-grid">
                @forelse($national as $item)
                    <article class="story-card" data-reveal data-reveal-delay="{{ $loop->index % 2 }}">
                        <div class="story-card__media"><x-article-cover :article="$item" /></div>
                        <div class="story-card__body">
                            <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                            <h3 class="story-card__title"><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                            <p class="story-card__excerpt story-summary">{{ $item->summary(100) }}</p>
                            <p class="story-card__meta"><span>{{ $item->read_minutes }} {{ __('menit baca') }}</span></p>
                        </div>
                    </article>
                @empty
                    <p class="meta">{{ __('Belum ada berita nasional.') }}</p>
                @endforelse
            </div>

        </div>

        <aside class="popular">
            <div class="section-head">
                <h2>{{ __('TERPOPULER HARI INI') }}</h2>
            </div>
            @forelse($popular as $item)
                <a class="rank" href="{{ route('article.show', $item->slug) }}">
                    <strong @class(['is-top' => $loop->first])>{{ $loop->iteration }}</strong>
                    <div>
                        <h3>{{ $item->title }}</h3>
                        <p>{{ $item->views_total }} {{ __('kali dibaca') }}</p>
                    </div>
                </a>
            @empty
                <p class="meta" style="padding: 1rem 1.15rem">{{ __('Belum ada berita.') }}</p>
            @endforelse
            <x-ad-slot type="halfpage" />
        </aside>
    </section>

    @foreach(['internasional', 'teknologi', 'olahraga'] as $sectionSlug)
        @if($sectionMap->has($sectionSlug))
            @include('home.sections.'.$sectionMap[$sectionSlug]['layout'], ['section' => $sectionMap[$sectionSlug]])
        @endif
    @endforeach

    @foreach($sectionMap as $sectionSlug => $section)
        @unless(in_array($sectionSlug, $specialSectionSlugs, true))
            @include('home.sections.'.$section['layout'], ['section' => $section])
        @endunless
    @endforeach

    @if($opinions->isNotEmpty())
        <section class="lower-grid opinion-layout">
            <div>
                <div class="section-head">
                    <h2>OPINI &amp; ESAI</h2>
                    <a href="{{ route('channel.show', 'opini') }}">{{ __('Semua Esai') }} &rarr;</a>
                </div>
                <div class="opinion-grid opinion-grid--home">
                    @foreach($opinions as $item)
                        <article class="opinion-card opinion-quote" data-reveal>
                            <span class="opinion-quote__mark" aria-hidden="true">“</span>
                            <p class="kicker">{{ __('PERSPEKTIF DIGITAL') }}</p>
                            <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                            <div class="opinion-quote__by">
                                <span class="opinion-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->author?->name ?: 'K', 0, 1)) }}</span>
                                <span><strong>{{ $item->author?->name ?: __('Redaksi KRONIKA') }}</strong><small>{{ __('Peneliti dan kolumnis KRONIKA') }}</small></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            <aside class="opinion-ad" aria-label="{{ __('Ruang iklan') }}">
                <x-ad-slot type="rectangle" />
            </aside>
        </section>
    @endif

    <section class="section lensa-section">
        <div class="section-head">
            <h2>{{ __('Lensa Kronika') }}</h2>
            <a href="{{ route('search').'?lensa=1' }}">{{ __('Jurnalisme Visual Hari Ini') }} &rarr;</a>
        </div>
        @if($lensa->isNotEmpty())
            @php($leadLensa = $lensa->first())
            <div class="lensa-essay">
                <a class="lensa-lead" href="{{ route('article.show', $leadLensa->slug) }}">
                    <div class="lensa-lead__media"><x-article-cover :article="$leadLensa" /></div>
                    <span class="lensa-lead__shade" aria-hidden="true"></span>
                    <span class="lensa-number">01 / {{ str_pad((string) $lensa->count(), 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="lensa-caption">
                        <p class="kicker">{{ __('LIPUTAN LANGSUNG') }}</p>
                        <h3>{{ $leadLensa->title }}</h3>
                        <p>{{ $labels->channel($leadLensa->channel) }} &middot; {{ $leadLensa->published_at?->translatedFormat('d M Y') }}</p>
                    </div>
                </a>
                <div class="lensa-support">
                    @foreach($lensa->slice(1) as $index => $item)
                        <a class="lensa-support__item" href="{{ route('article.show', $item->slug) }}">
                            <div class="lensa-support__media"><x-article-cover :article="$item" /></div>
                            <div class="lensa-support__copy"><span class="lensa-support__number">{{ str_pad((string) ($index + 2), 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $item->title }}</h3><p>{{ $labels->channel($item->channel) }} &middot; {{ $item->published_at?->translatedFormat('d M Y') }}</p></div>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <p class="meta">{{ __('Belum ada laporan visual.') }}</p>
        @endif
    </section>
</div>
@endsection
