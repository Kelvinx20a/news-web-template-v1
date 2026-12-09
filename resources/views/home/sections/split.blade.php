@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
    $features = $articles->take(2);
    $rows = $articles->slice(2)->take(4);
@endphp

@if($features->isNotEmpty())
    <section class="section category-section category-section--split" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div class="split-layout">
            <div class="split-features">
                @foreach($features as $item)
                    <a class="split-card" href="{{ route('article.show', $item->slug) }}" data-reveal>
                        <span class="split-card__media">
                            <x-article-cover :article="$item" />
                            <span class="split-card__badge">{{ $labels->channel($item->channel) }}</span>
                        </span>
                        <span class="split-card__body">
                            <span class="kicker">{{ __('SOROTAN POLITIK') }}</span>
                            <strong>{{ $item->title }}</strong>
                            <span>{{ $item->summary(110) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            @if($rows->isNotEmpty())
                <div class="split-list">
                    @foreach($rows as $index => $item)
                        <a class="split-row" href="{{ route('article.show', $item->slug) }}" data-reveal data-reveal-delay="{{ $index % 2 }}">
                            <span class="split-row__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="split-row__body">
                                <strong>{{ $item->title }}</strong>
                                <small>{{ $labels->channel($item->channel) }} &middot; {{ $item->published_at?->translatedFormat('d M Y') }}</small>
                            </span>
                            <span class="split-row__arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
