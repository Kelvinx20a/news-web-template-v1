@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
    $lead = $articles->first();
    $rows = $articles->slice(1)->take(4);
@endphp

@if($lead)
    <section class="section category-section category-section--market" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div class="market-layout">
            <a class="market-lead" href="{{ route('article.show', $lead->slug) }}" data-reveal>
                <span class="market-lead__media"><x-article-cover :article="$lead" /></span>
                <span class="market-lead__body">
                    <span class="market-eyebrow">{{ __('LAPORAN UTAMA') }}</span>
                    <strong class="market-lead__title">{{ $lead->title }}</strong>
                    <span class="market-lead__summary">{{ $lead->summary(150) }}</span>
                    <span class="market-meta">{{ $lead->read_minutes }} {{ __('menit baca') }} &middot; {{ $lead->published_at?->translatedFormat('d M Y') }}</span>
                </span>
            </a>

            <div class="market-list">
                @foreach($rows as $index => $item)
                    <a class="market-row" href="{{ route('article.show', $item->slug) }}" data-reveal data-reveal-delay="{{ $index % 2 }}">
                        <span class="market-row__index">{{ str_pad((string) ($index + 2), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="market-row__body">
                            <span class="kicker">{{ $labels->channel($item->channel) }}</span>
                            <strong>{{ $item->title }}</strong>
                            <small>{{ $item->read_minutes }} {{ __('menit baca') }} &middot; {{ $item->published_at?->translatedFormat('d M Y') }}</small>
                        </span>
                        <span @class(['market-trend', 'is-up' => $index % 2 === 0, 'is-down' => $index % 2 === 1]) aria-hidden="true">
                            {{ $index % 2 === 0 ? '▲' : '▼' }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
