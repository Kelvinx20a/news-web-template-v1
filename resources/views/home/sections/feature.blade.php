@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
@endphp

@if($articles->isNotEmpty())
    <section class="section category-section category-section--feature" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div
            class="tech-feature"
            x-data="heroCarousel({ count: {{ $articles->count() }}, interval: 8000 })"
            @mouseenter="hold(true)"
            @mouseleave="hold(false)"
            @keydown.left.prevent="prev()"
            @keydown.right.prevent="next()"
            tabindex="0"
            role="region"
            aria-roledescription="carousel"
            aria-label="{{ __('Sorotan :name', ['name' => $label]) }}"
        >
            <div class="tech-feature__stage">
                @foreach($articles as $index => $item)
                    <a
                        class="tech-slide"
                        href="{{ route('article.show', $item->slug) }}"
                        :class="{ 'is-active': active === {{ $index }} }"
                        :aria-hidden="active !== {{ $index }}"
                    >
                        <span class="tech-slide__media">
                            <x-article-cover :article="$item" />
                            <span class="tech-slide__scan" aria-hidden="true"></span>
                            <span class="tech-slide__badge">{{ __('TEKNOLOGI') }}</span>
                        </span>
                        <span class="tech-slide__body">
                            <span class="kicker">{{ $labels->channel($item->channel) }}</span>
                            <strong>{{ $item->title }}</strong>
                            <span>{{ $item->summary(140) }}</span>
                            <small>{{ $item->read_minutes }} {{ __('menit baca') }} &middot; {{ $item->published_at?->translatedFormat('d M Y') }}</small>
                        </span>
                    </a>
                @endforeach
            </div>

            @if($articles->count() > 1)
                <div class="tech-feature__side" aria-label="{{ __('Daftar sorotan') }}">
                    <p class="tech-feature__label">{{ __('INDEKS') }}</p>
                    @foreach($articles as $index => $item)
                        <a
                            class="tech-side-item"
                            href="{{ route('article.show', $item->slug) }}"
                            @mouseenter="go({{ $index }})"
                            @focus="go({{ $index }})"
                            :class="{ 'is-active': active === {{ $index }} }"
                        >
                            <span class="tech-side-item__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="tech-side-item__body">
                                <strong>{{ $item->title }}</strong>
                                <small>{{ $item->read_minutes }} {{ __('menit baca') }}</small>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
