@php
    $label = app(\App\Services\DbLabelLocalizer::class)->channel($section['channel']);
    $articles = $section['articles'];
@endphp

@if($articles->isNotEmpty())
    <section class="section category-section category-section--rail" aria-label="{{ __('Kategori :name', ['name' => $label]) }}">
        <div class="section-head">
            <h2>{{ mb_strtoupper($label) }}</h2>
            <a href="{{ route('channel.show', $section['channel']->slug) }}">{{ __('Lihat kategori') }} &rarr;</a>
        </div>

        <div class="rail-carousel" x-data="scrollRail()">
            <div class="rail-carousel__controls">
                <button type="button" @click="scroll(-1)" aria-label="{{ __('Artikel sebelumnya') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                </button>
                <button type="button" @click="scroll(1)" aria-label="{{ __('Artikel berikutnya') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </div>

            <div class="rail-carousel__track" x-ref="track" tabindex="0" aria-label="{{ __('Daftar artikel :name', ['name' => $label]) }}">
                @foreach($articles as $index => $item)
                    <a class="rail-story" href="{{ route('article.show', $item->slug) }}" data-reveal data-reveal-delay="{{ $index % 3 }}">
                        <span class="rail-story__media">
                            <x-article-cover :article="$item" />
                            <span class="rail-story__badge">{{ __('DUNIA') }}</span>
                        </span>
                        <span class="rail-story__body">
                            <span class="kicker">{{ $labels->channel($item->channel) }}</span>
                            <strong>{{ $item->title }}</strong>
                            <span class="rail-story__summary">{{ $item->summary(105) }}</span>
                            <small>{{ $item->read_minutes }} {{ __('menit baca') }} &middot; {{ $item->published_at?->translatedFormat('d M Y') }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
