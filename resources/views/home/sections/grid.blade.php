@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
@endphp

@if($articles->isNotEmpty())
    <section class="section category-section category-section--grid" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div class="category-card-grid">
            @foreach($articles as $index => $item)
                <a class="category-card" href="{{ route('article.show', $item->slug) }}" data-reveal data-reveal-delay="{{ $index % 3 }}">
                    <span class="category-card__media"><x-article-cover :article="$item" /></span>
                    <span class="category-card__body">
                        <span class="kicker">{{ $labels->channel($item->channel) }}</span>
                        <strong>{{ $item->title }}</strong>
                        <span>{{ $item->summary(95) }}</span>
                        <small>{{ $item->read_minutes }} {{ __('menit baca') }}</small>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif
