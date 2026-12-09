@extends('layouts.app')

@section('content')
<div class="site-wrap py-8">
    @php
        $isEditorPick = ($filters['pilihan'] ?? '') === 'editor';
    @endphp
    <p class="breadcrumb"><a href="{{ route('home') }}">{{ __('Beranda') }}</a> / {{ $isEditorPick ? __('Pilihan Editor') : __('Pencarian') }}</p>

    <header class="channel-heading">
        <p class="kicker">ARSIP KRONIKA</p>
        <h1>{{ $isEditorPick ? __('Pilihan Editor') : __('Pencarian') }}</h1>
        <p>{{ $isEditorPick ? __('Laporan pilihan editor KRONIKA.') : __('Cari berita, topik, atau kata kunci') }}</p>
    </header>

    <form class="search-filters public-filter-bar" action="{{ route('search') }}" method="GET" role="search">
        <label class="public-filter-search">
            <span class="sr-only">{{ __('Kata kunci') }}</span>
            <svg class="public-filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
            <input type="search" name="q" value="{{ $term }}" placeholder="{{ __('Cari judul artikel...') }}" maxlength="120">
            <button class="public-filter-submit" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg><span>{{ __('Cari') }}</span></button>
        </label>
        <label>
            <span class="sr-only">{{ __('Kurasi') }}</span>
            <div class="search-select-wrap" x-data="{ open: false, value: @js($filters['pilihan'] ?? ''), label: @js(($filters['pilihan'] ?? '') === 'editor' ? __('Pilihan Editor') : __('Semua artikel')) }" @click.outside="open = false">
                <input type="hidden" name="pilihan" :value="value">
                <button class="search-select-trigger" type="button" @click="open = !open" :aria-expanded="open">
                    <span x-text="label"></span>
                    <svg aria-hidden="true" viewBox="0 0 24 24" :class="open ? 'is-open' : ''"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="search-select-menu" x-show="open" x-transition x-cloak>
                    <button type="button" class="search-select-option" :class="value === '' && 'is-selected'" @click="value = ''; label = @js(__('Semua artikel')); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                        <span>{{ __('Semua artikel') }}</span><span class="search-select-check">✓</span>
                    </button>
                    <button type="button" class="search-select-option" :class="value === 'editor' && 'is-selected'" @click="value = 'editor'; label = @js(__('Pilihan Editor')); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                        <span>{{ __('Pilihan Editor') }}</span><span class="search-select-check">✓</span>
                    </button>
                </div>
            </div>
        </label>
        <label>
            <span class="sr-only">{{ __('Kategori') }}</span>
            <div class="search-select-wrap" x-data="{ open: false, value: @js($filters['kanal']), label: @js($filters['kanal'] === '' ? __('Semua kategori') : optional($channels->firstWhere('slug', $filters['kanal']))?->name ?? __('Semua kategori')) }" @click.outside="open = false">
                <input type="hidden" name="kanal" :value="value">
                <button class="search-select-trigger" type="button" @click="open = !open" :aria-expanded="open">
                    <span x-text="label"></span>
                    <svg aria-hidden="true" viewBox="0 0 24 24" :class="open ? 'is-open' : ''"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="search-select-menu" x-show="open" x-transition x-cloak>
                    <button type="button" class="search-select-option" :class="value === '' && 'is-selected'" @click="value = ''; label = @js(__('Semua kategori')); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                        <span>{{ __('Semua kategori') }}</span><span class="search-select-check">✓</span>
                    </button>
                    @foreach($channels as $channel)
                        <button type="button" class="search-select-option" :class="value === @js($channel->slug) && 'is-selected'" @click="value = @js($channel->slug); label = @js($labels->channel($channel)); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                            <span>{{ $labels->channel($channel) }}</span><span class="search-select-check">✓</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </label>
        <label>
            <span class="sr-only">{{ __('Rentang waktu') }}</span>
            <div class="search-select-wrap" x-data="{ open: false, value: @js($filters['rentang']), label: @js(collect(['' => __('Semua waktu'), '24j' => __('24 jam terakhir'), '7h' => __('7 hari terakhir'), '30h' => __('30 hari terakhir'), 'tahun' => __('Satu tahun terakhir')])->get($filters['rentang'], __('Semua waktu'))) }" @click.outside="open = false">
                <input type="hidden" name="rentang" :value="value">
                <button class="search-select-trigger" type="button" @click="open = !open" :aria-expanded="open">
                    <span x-text="label"></span>
                    <svg aria-hidden="true" viewBox="0 0 24 24" :class="open ? 'is-open' : ''"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="search-select-menu" x-show="open" x-transition x-cloak>
                    @foreach(['' => __('Semua waktu'), '24j' => __('24 jam terakhir'), '7h' => __('7 hari terakhir'), '30h' => __('30 hari terakhir'), 'tahun' => __('Satu tahun terakhir')] as $value => $label)
                        <button type="button" class="search-select-option" :class="value === @js($value) && 'is-selected'" @click="value = @js($value); label = @js($label); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                            <span>{{ $label }}</span><span class="search-select-check">✓</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </label>
        <label>
            <span class="sr-only">{{ __('Urutkan') }}</span>
            <div class="search-select-wrap" x-data="{ open: false, value: @js($filters['urut']), label: @js(collect(['terbaru' => __('Terbaru'), 'terlama' => __('Terlama'), 'terpopuler' => __('Terpopuler')])->get($filters['urut'], __('Terbaru'))) }" @click.outside="open = false">
                <input type="hidden" name="urut" :value="value">
                <button class="search-select-trigger" type="button" @click="open = !open" :aria-expanded="open">
                    <span x-text="label"></span>
                    <svg aria-hidden="true" viewBox="0 0 24 24" :class="open ? 'is-open' : ''"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="search-select-menu" x-show="open" x-transition x-cloak>
                    @foreach(['terbaru' => __('Terbaru'), 'terlama' => __('Terlama'), 'terpopuler' => __('Terpopuler')] as $value => $label)
                        <button type="button" class="search-select-option" :class="value === @js($value) && 'is-selected'" @click="value = @js($value); label = @js($label); open = false; $nextTick(() => $el.closest('form').requestSubmit())">
                            <span>{{ $label }}</span><span class="search-select-check">✓</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </label>
    </form>

    @if(($filters['pilihan'] ?? '') === 'editor')
        <p class="search-summary">{{ __('Menampilkan') }} <strong>{{ __('Pilihan Editor') }}</strong> &middot; {{ $articles->total() }} {{ __('artikel ditemukan') }}</p>
    @elseif($term !== '')
        <p class="search-summary">{{ __('Hasil pencarian untuk') }} <strong>“{{ $term }}”</strong> &middot; {{ $articles->total() }} {{ __('artikel ditemukan') }}</p>
    @endif

    <div class="search-results">
        @forelse($articles as $article)
            <article class="search-result" data-reveal>
                <div class="search-result-thumb"><x-article-cover :article="$article" /></div>
                <div>
                    <div class="search-result-flags">
                        <p class="kicker">{{ $labels->channel($article->channel) }}</p>
                        @if($article->is_editors_pick)
                            <span class="search-result-flag">{{ __('Pilihan Editor') }}</span>
                        @endif
                    </div>
                    <h2><a href="{{ route('article.show', $article->slug) }}">{{ $article->title }}</a></h2>
                    <p class="excerpt story-summary">{{ $article->summary(140) }}</p>
                    <p class="meta">{{ __('Oleh') }} {{ $article->author?->name }} &middot; {{ $article->published_at?->translatedFormat('d F Y') }} &middot; {{ $article->read_minutes }} {{ __('menit baca') }}</p>
                </div>
            </article>
            @if($loop->iteration === 3)
                <x-ad-slot type="inline" />
            @endif
        @empty
            <div class="search-empty">
                <strong>{{ __('Tidak ada artikel yang cocok.') }}</strong>
                <p>{{ __('Coba kata kunci lain atau ubah filter.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $articles->links() }}</div>
</div>
@endsection
