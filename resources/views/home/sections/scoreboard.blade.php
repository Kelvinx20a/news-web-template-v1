@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
    $lead = $articles->first();
    $rows = $articles->slice(1)->take(3);
@endphp

@if($lead)
    <section class="section category-section category-section--scoreboard" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div class="score-layout">
            <a class="score-lead" href="{{ route('article.show', $lead->slug) }}" data-reveal>
                <span class="score-lead__media"><x-article-cover :article="$lead" /></span>
                <span class="score-lead__shade" aria-hidden="true"></span>
                <span class="score-lead__number" aria-hidden="true">01</span>
                <span class="score-lead__body">
                    <span class="kicker">{{ $labels->channel($lead->channel) }}</span>
                    <strong>{{ $lead->title }}</strong>
                    <span>{{ $lead->summary(120) }}</span>
                    <small>{{ $lead->read_minutes }} {{ __('menit baca') }}</small>
                </span>
            </a>

            <div class="score-stack">
                @foreach($rows as $index => $item)
                    <a class="score-card" href="{{ route('article.show', $item->slug) }}" data-reveal data-reveal-delay="{{ $index % 2 }}">
                        <span class="score-card__number">{{ str_pad((string) ($index + 2), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="score-card__body">
                            <span class="kicker">{{ $labels->channel($item->channel) }}</span>
                            <strong>{{ $item->title }}</strong>
                            <small>{{ $item->published_at?->translatedFormat('d M Y') }} &middot; {{ $item->read_minutes }} {{ __('menit baca') }}</small>
                        </span>
                        <span class="score-card__arrow" aria-hidden="true">&rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
