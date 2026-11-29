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
<div class="site-wrap py-8">
    <p class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Beranda') }}</a> /
        <a href="{{ route('channel.show', $article->channel->slug) }}">{{ $labels->channel($article->channel) }}</a> /
        {{ \Illuminate\Support\Str::limit($article->title, 60) }}
    </p>

    <div class="article-layout">
        <article>
            <p class="kicker">{{ $labels->channel($article->channel) }}</p>
            <h1>{{ $article->title }}</h1>
            <div class="article-meta">
                <strong>{{ __('Oleh') }} {{ $article->author->name }}</strong>
                <span aria-hidden="true">&bull;</span>
                <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('d F Y') }}</time>
                <span aria-hidden="true">&bull;</span>
                <span>{{ $article->read_minutes }} {{ __('menit baca') }}</span>
            </div>

            <div
                class="share-bar"
                x-data="articleShare({ url: @js($shareUrl), text: @js($article->title) })"
                aria-label="Bagikan artikel"
            >
                <span class="share-label">Bagikan</span>
                <button class="share-button" type="button" @click="copy()" :aria-label="copied ? 'Tautan tersalin' : 'Salin tautan artikel'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/></svg>
                    <span x-text="copied ? 'Tautan tersalin' : 'Salin tautan'"></span>
                </button>
                <a class="share-button" :href="whatsapp" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke WhatsApp">WhatsApp</a>
                <a class="share-button" :href="twitter" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke X">X</a>
                <a class="share-button" :href="facebook" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Facebook">Facebook</a>
                <span class="share-status" x-show="copied" x-cloak role="status">Tautan artikel disalin ke papan klip.</span>
            </div>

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
                        <button class="carousel-toggle" type="button" @click="toggleAutoplay()" :aria-label="autoplay ? 'Jeda autoplay' : 'Putar autoplay'" :title="autoplay ? 'Jeda autoplay' : 'Putar autoplay'">
                            <span x-show="autoplay" x-cloak aria-hidden="true">&#10074;&#10074;</span>
                            <span x-show="!autoplay" x-cloak aria-hidden="true">&#9654;</span>
                        </button>
                        <span class="carousel-hint">Panah &larr; &rarr; &middot; geser &middot; klik foto untuk perbesar</span>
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

            <div class="article-body font-serif text-lg leading-8 text-ink">{!! $article->body !!}</div>

            @if($article->tags->isNotEmpty())
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach($article->tags as $tag)
                        <a class="tag-chip" href="{{ route('tag.show', $tag->slug) }}">#{{ $labels->tag($tag) }}</a>
                    @endforeach
                </div>
            @endif
        </article>

        <aside class="article-aside">
            <div class="section-head">
                <h2>{{ __('Terpopuler di :name', ['name' => $labels->channel($article->channel)]) }}</h2>
            </div>
            @forelse($popular as $item)
                <div class="latest-item">
                    <p class="meta">{{ $labels->channel($item->channel) }}</p>
                    <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    <p class="meta">{{ $item->views_total }} {{ __('kali dibaca') }}</p>
                </div>
            @empty
                <p class="meta">{{ __('Belum ada berita.') }}</p>
            @endforelse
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
                    <article class="editor-card">
                        <div class="photo photo-{{ ($loop->iteration % 3) + 1 }}"><x-article-cover :article="$item" /></div>
                        <p class="kicker">{{ $labels->channel($item->channel) }}</p>
                        <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <p class="meta">{{ $item->read_minutes }} menit baca</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
