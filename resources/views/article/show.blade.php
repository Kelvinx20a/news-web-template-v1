@extends('layouts.app')

@php
    $shareUrl = route('article.show', $article->slug);
    $shareImage = $article->cover_url ? url($article->cover_url) : null;
    $shareDescription = $article->summary(155);
@endphp

@section('meta')
    <meta name="description" content="{{ $shareDescription }}">
    <link rel="canonical" href="{{ $shareUrl }}">
    <meta property="og:site_name" content="{{ config('kronika.name') }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $article->title }}">
    <meta property="og:description" content="{{ $shareDescription }}">
    <meta property="og:url" content="{{ $shareUrl }}">
    @if($shareImage)<meta property="og:image" content="{{ $shareImage }}">@endif
    <meta property="article:published_time" content="{{ $article->published_at?->toIso8601String() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $article->title }}">
    <meta name="twitter:description" content="{{ $shareDescription }}">
    @if($shareImage)<meta name="twitter:image" content="{{ $shareImage }}">@endif
@endsection

@section('content')
<div class="reading-progress" aria-hidden="true">
    <div class="reading-progress__bar" data-reading-progress></div>
</div>

<div class="site-wrap py-8">
    <p class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Beranda') }}</a> /
        <a href="{{ route('channel.show', $article->channel->slug) }}">{{ $labels->channel($article->channel) }}</a> /
        {{ \Illuminate\Support\Str::limit($article->title, 60) }}
    </p>

    <div class="article-layout">
        <article data-reading-article x-data="articleShare({ url: @js($shareUrl), text: @js($article->title) })">
            <div class="article-reader">
            <header class="article-heading">
                <p class="kicker">{{ $labels->channel($article->channel) }}</p>
                <h1>{{ $article->title }}</h1>
                <div class="article-meta">
                    <strong>{{ __('Oleh') }} {{ $article->author->name }}</strong>
                    <span aria-hidden="true">&bull;</span>
                    <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('d F Y') }}</time>
                    <span aria-hidden="true">&bull;</span>
                    <span>{{ $article->read_minutes }} {{ __('menit baca') }}</span>
                </div>
            </header>
            </div>

            <div class="article-media">
            @php
                $slides = $article->imageMedia->sortBy('sort_order')->values();
                $defaultCaption = $article->image_caption ?: 'Ilustrasi laporan utama KRONIKA.';
                $gallerySlides = $slides->map(fn ($media) => [
                    'url' => $media->url,
                    'caption' => $media->caption ?: $defaultCaption,
                ])->values()->all();
            @endphp

            <div
                class="article-carousel {{ $slides->count() === 1 ? 'is-single' : '' }}"
                x-data="articleGallery(@js($gallerySlides), { interval: 5000 })"
                @keydown.left.prevent="prev()"
                @keydown.right.prevent="next()"
                @touchstart.passive="touchStart($event)"
                @touchend.passive="touchEnd($event)"
                tabindex="0"
                role="region"
                aria-roledescription="carousel"
                aria-label="Galeri foto artikel"
            >
                <div class="carousel-viewport">
                    @forelse($slides as $index => $media)
                        <figure class="carousel-slide" :class="active === {{ $index }} && 'is-active'" :aria-hidden="active !== {{ $index }}">
                            <div
                                class="photo is-zoomable"
                                role="button"
                                tabindex="0"
                                @click="openLightbox({{ $index }})"
                                @keydown.enter.prevent="openLightbox({{ $index }})"
                                aria-label="Perbesar foto {{ $index + 1 }}"
                            >
                                <x-article-media :media="$media" :title="$article->title" />
                            </div>
                            <figcaption>{{ $media->caption ?: $defaultCaption }}</figcaption>
                        </figure>
                    @empty
                        <figure class="article-figure">
                            <div class="photo"><x-article-cover :article="$article" /></div>
                            <figcaption>{{ $defaultCaption }}</figcaption>
                        </figure>
                    @endforelse
                </div>

                <template x-if="count > 1">
                    <div>
                        <button class="carousel-arrow is-prev" type="button" @click="prev()" aria-label="Foto sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                        </button>
                        <button class="carousel-arrow is-next" type="button" @click="next()" aria-label="Foto berikutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </template>

                @if($slides->isNotEmpty())
                    <div class="carousel-bar">
                        <span class="carousel-counter" x-text="`${active + 1} / ${count}`"></span>
                        <div class="carousel-dots">
                            @foreach($slides as $index => $media)
                                <button class="carousel-dot" type="button" @click="go({{ $index }})" :class="active === {{ $index }} && 'is-active'" aria-label="Lihat foto {{ $index + 1 }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div
                    class="lightbox"
                    x-show="lightboxOpen"
                    x-cloak
                    @click.self="closeLightbox()"
                    @keydown.escape.window="closeLightbox()"
                    @keydown.left.prevent="prev()"
                    @keydown.right.prevent="next()"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Pratinjau foto artikel"
                >
                    <button class="lightbox-close" type="button" @click="closeLightbox()" aria-label="Tutup pratinjau">&times;</button>
                    <button class="lightbox-arrow is-prev" type="button" @click="prev()" aria-label="Foto sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                    </button>
                    <figure>
                        <img :src="slides[active]?.url" :alt="slides[active]?.caption || ''">
                        <figcaption x-text="`${active + 1} / ${count}${slides[active]?.caption ? ' · ' + slides[active].caption : ''}`"></figcaption>
                    </figure>
                    <button class="lightbox-arrow is-next" type="button" @click="next()" aria-label="Foto berikutnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
            </div>

            <div class="article-reader">
            <div class="article-body font-serif text-lg leading-8 text-ink" @copy="copyArticleSelection($event)">{!! $article->body !!}</div>

            @php
                $keywordList = collect(explode(',', (string) $article->keywords))
                    ->map(fn ($keyword) => trim($keyword))
                    ->filter()
                    ->unique(fn ($keyword) => mb_strtolower($keyword))
                    ->values();
                $tagsByName = $article->tags->keyBy(fn ($tag) => mb_strtolower($tag->name));
            @endphp

            @if($keywordList->isNotEmpty() || $article->tags->isNotEmpty())
                <section class="article-keywords" aria-label="{{ __('Kata kunci artikel') }}">
                    <span class="article-keywords__label">{{ __('Kata kunci') }}</span>
                    <div class="article-keywords__list">
                        @forelse($keywordList as $keyword)
                            @php $tag = $tagsByName->get(mb_strtolower($keyword)); @endphp
                            @if($tag)
                                <a class="tag-chip" href="{{ route('tag.show', $tag->slug) }}">#{{ $labels->tag($tag) }}</a>
                            @else
                                <span class="tag-chip">{{ $keyword }}</span>
                            @endif
                        @empty
                            @foreach($article->tags as $tag)
                                <a class="tag-chip" href="{{ route('tag.show', $tag->slug) }}">#{{ $labels->tag($tag) }}</a>
                            @endforeach
                        @endforelse
                    </div>
                </section>
            @endif

            <div class="share-bar article-share-bottom" aria-label="Bagikan artikel">
                <div class="share-lead">
                    <span class="share-label">Bagikan artikel</span>
                    <p class="share-hint">Salin tautan atau bagikan ke media sosial.</p>
                </div>
                <div class="share-actions">
                    <button class="share-button is-primary" type="button" @click="copy()" :aria-label="copied ? 'Tautan tersalin' : 'Salin tautan artikel'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/></svg>
                        <span x-text="copied ? 'Tautan tersalin' : 'Salin tautan'"></span>
                    </button>
                    <a class="share-button" :href="whatsapp" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke WhatsApp">WhatsApp</a>
                    <a class="share-button" :href="twitter" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke X">X</a>
                    <a class="share-button" :href="facebook" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Facebook">Facebook</a>
                </div>
                <span class="share-status" x-show="copied" x-cloak role="status">Tautan artikel disalin ke papan klip.</span>
            </div>
            </div>
        </article>

        <aside class="article-aside">
            <div class="popular-panel">
                <div class="popular-panel__head">
                    <span class="popular-panel__eyebrow">{{ __('Paling banyak dibaca') }}</span>
                    <h2>{{ __('Terpopuler di :name', ['name' => $labels->channel($article->channel)]) }}</h2>
                    <span class="popular-panel__rule" aria-hidden="true"></span>
                </div>
                <div class="popular-panel__list">
                    @forelse($popular as $item)
                        <a class="popular-story" href="{{ route('article.show', $item->slug) }}">
                            <span class="popular-story__rank" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="popular-story__body">
                                <p class="meta">{{ $labels->channel($item->channel) }}</p>
                                <h3>{{ $item->title }}</h3>
                            </div>
                        </a>
                    @empty
                        <p class="meta">{{ __('Belum ada berita.') }}</p>
                    @endforelse
                </div>
            </div>
            <x-ad-slot type="rectangle" />
        </aside>
    </div>

    @if($related->isNotEmpty())
        <section class="content-section">
            <div class="section-head">
                <h2>{{ __('Baca Juga') }}</h2>
            </div>
            <div class="editor-grid">
                @foreach($related as $item)
                    <article class="story-card" data-reveal>
                        <div class="story-card__media"><x-article-cover :article="$item" /></div>
                        <div class="story-card__body">
                            <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                            <h3 class="story-card__title"><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                            <p class="story-card__meta">{{ $item->read_minutes }} {{ __('menit baca') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
