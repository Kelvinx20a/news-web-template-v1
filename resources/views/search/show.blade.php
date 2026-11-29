@extends('layouts.app')

@section('content')
<div class="site-wrap py-8">
    <p class="breadcrumb"><a href="{{ route('home') }}">{{ __('Beranda') }}</a> / {{ __('Pencarian') }}</p>

    <header class="channel-heading">
        <p class="kicker">ARSIP KRONIKA</p>
        <h1>{{ __('Pencarian') }}</h1>
        <p>{{ __('Cari berita, topik, atau kata kunci') }}</p>
    </header>

    <form class="search-filters" action="{{ route('search') }}" method="GET" role="search">
        <label>
            <span>{{ __('Kata kunci') }}</span>
            <input type="search" name="q" value="{{ $term }}" placeholder="{{ __('Cari berita, topik, atau kata kunci') }}" maxlength="120">
        </label>
        <label>
            <span>{{ __('Kanal') }}</span>
            <select name="kanal">
                <option value="">{{ __('Semua kanal') }}</option>
                @foreach($channels as $channel)
                    <option value="{{ $channel->slug }}" @selected($filters['kanal'] === $channel->slug)>{{ $labels->channel($channel) }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>{{ __('Rentang waktu') }}</span>
            <select name="rentang">
                @foreach(['' => __('Semua waktu'), '24j' => __('24 jam terakhir'), '7h' => __('7 hari terakhir'), '30h' => __('30 hari terakhir'), 'tahun' => __('Satu tahun terakhir')] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['rentang'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>{{ __('Urutkan') }}</span>
            <select name="urut">
                @foreach(['terbaru' => __('Terbaru'), 'terlama' => __('Terlama'), 'terpopuler' => __('Terpopuler')] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['urut'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="search-submit">{{ __('Cari') }}</button>
    </form>

    @if($term !== '')
        <p class="search-summary">{{ __('Hasil pencarian untuk') }} <strong>“{{ $term }}”</strong> &middot; {{ $articles->total() }} {{ __('artikel ditemukan') }}</p>
    @endif

    <div class="search-results">
        @forelse($articles as $article)
            <article class="search-result">
                <div class="search-result-thumb"><x-article-cover :article="$article" /></div>
                <div>
                    <p class="kicker">{{ $labels->channel($article->channel) }}</p>
                    <h2><a href="{{ route('article.show', $article->slug) }}">{{ $article->title }}</a></h2>
                    <p class="excerpt story-summary">{{ $article->summary(120) }}</p>
                    <p class="meta">{{ __('Oleh') }} {{ $article->author->name }} &middot; {{ $article->published_at?->translatedFormat('d F Y') }} &middot; {{ $article->read_minutes }} {{ __('menit baca') }}</p>
                </div>
            </article>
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
