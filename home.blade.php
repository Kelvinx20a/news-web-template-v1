@extends('layouts.app') @section('content')
<div class="site-wrap mx-auto max-w-[77.5rem] px-4 py-6 lg:px-8">
    <div class="mb-5 flex flex-wrap items-center gap-3 border-y border-line py-3 text-xs text-ink-soft">
        <span>PASAR MODAL</span><b> IHSG: 7.798,98</b><i>-0,24% (-18,62)</i
        ><span class="ml-auto hidden md:inline"
            >USD/IDR: 15.620 &nbsp; · &nbsp; LOGAM: 94.812 &nbsp; · &nbsp;
            MINYAK WTI: $71,20</span
        >
    </div>
    @if($breaking)<div class="mb-8 rounded-lg border border-accent/20 bg-accent-soft px-4 py-3 text-sm"><strong>TERKINI</strong> <a href="{{ route('article.show', $breaking->slug) }}">{{ $breaking->title }}</a><span class="meta"> · {{ $breaking->read_minutes }} menit baca</span></div>@endif
    <section class="home-grid grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <article class="hero-story">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">
                {{ $featured ? mb_strtoupper($labels->channel($featured->channel)) : mb_strtoupper(__('Berita')) }}
                <span>Fokus Utama</span>
            </p>
            <h1 class="mt-3 font-serif text-4xl font-bold leading-tight md:text-6xl"><a class="hover:text-accent" href="{{ $featured ? route('article.show', $featured->slug) : '#' }}">{{ $featured?->title ?? 'Inflasi Kuartal Ketiga Terkendali, Bank Sentral Pertahankan Suku Bunga' }}</a></h1>
            <p class="mt-5 max-w-3xl text-lg leading-8 text-ink-soft">@if($featured){{ $featured->summary(180) }}@endif</p>
            <p class="text-sm text-ink-soft">
                Oleh {{ $featured?->author?->name ?? 'Hendra Kusuma' }} &nbsp; ·
                &nbsp; 24 Okt 2024 &nbsp; · &nbsp; {{ $featured?->read_minutes
                ?? 4 }} menit baca
            </p>
            <div class="hero-image mt-8 h-80 rounded-xl bg-gradient-to-br from-ink/10 to-accent/20"></div>
            <p class="mt-2 text-xs text-ink-soft">
                Gedung pertemuan dan suasana laporan utama KRONIKA.
            </p>
            <div class="mt-8 grid gap-5 border-t border-line pt-6 sm:grid-cols-2">@foreach($supporting as $item)<div><p class="text-xs font-bold uppercase tracking-[.18em] text-accent">{{ $labels->channel($item->channel) }}</p><h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3><p class="text-sm text-ink-soft">{{ $item->summary(90) }}</p></div>@endforeach</div>
        </article>
        <aside class="latest rounded-xl border border-line bg-paper p-5 shadow-sm">
            <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3">
                <h2>Terbaru</h2>
                <a href="#">Lihat Semua Indeks →</a>
            </div>
            @forelse($latest as $item)
            <div class="border-b border-line py-4 last:border-0">
                <p class="text-sm text-ink-soft">
                    {{ $item->published_at?->format('H:i') }} &nbsp;
                    <b>{{ $item->channel->name }}</b>
                </p>
                <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
            </div>
            @empty
            <p class="text-sm text-ink-soft">Belum ada berita.</p>
            @endforelse
            <div class="mt-5 rounded-lg bg-accent-soft p-4 text-sm">
                <b>◉ RUANG BERITA TERVERIFIKASI</b>
                <p>
                    Pembaruan berita dipantau 24 jam nonstop oleh meja redaksi
                    nasional.
                </p>
            </div>
        </aside>
    </section>
    <section class="content-section mt-16 border-t border-line pt-8">
        <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3">
            <h2>Pilihan Editor</h2>
            <a href="#">Kurasi Laporan Mendalam Pekan Ini</a>
        </div>
        <div class="editor-grid grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($editors as $item)
            <article class="editor-card rounded-xl border border-line bg-paper p-4 shadow-sm">
                <div class="mb-4 h-36 rounded-lg bg-paper-alt"></div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">{{ $item->channel->name }}</p>
                <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                <div class="meta">
                    {{ $item->author->name }}
                    <span>{{ $item->read_minutes }} menit baca</span>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    <x-ad-slot type="in-feed banner" />
    <section class="lower-grid mt-16 grid gap-10 border-t border-line pt-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div>
            <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3">
                <h2>NASIONAL & POLITIK</h2>
                <a href="#">Kategori Nasional →</a>
            </div>
            <div class="divide-y divide-line">
                @foreach($national as $item)
                <article class="grid gap-4 border-b border-line py-5 sm:grid-cols-[1fr_8rem]">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">{{ $item->channel->name }}</p>
                        <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <p class="text-sm text-ink-soft">{{ $item->read_minutes }} menit baca</p>
                    </div>
                    <div class="h-24 rounded-lg bg-paper-alt"></div>
                </article>
                @endforeach
            </div>
            <div class="mt-8 rounded-xl bg-paper-alt p-5">
                <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3">
                    <h2>KOLOM OPINI & ESAI</h2>
                    <a href="#">Semua Esai →</a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach($opinions as $item)
                    <article class="grid gap-4 border-b border-line py-5 sm:grid-cols-[1fr_8rem]">
                        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PERSPEKTIF DIGITAL</p>
                        <h3>“{{ $item->title }}”</h3>
                        <p class="text-sm text-ink-soft">
                            {{ $item->author->name }}<br />Peneliti dan kolumnis
                            KRONIKA
                        </p>
                    </article>
                    @endforeach
                </div>
            </div>
        </div>
        <aside class="latest rounded-xl border border-line bg-paper p-5 shadow-sm">
            <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3"><h2>TERPOPULER HARI INI</h2></div>
            @foreach($popular as $item)
            <div class="flex gap-4 border-b border-line py-4 last:border-0">
                <strong>{{ $loop->iteration }}</strong>
                <div>
                    <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    <p class="text-sm text-ink-soft">{{ $item->views_total }} kali dibaca</p>
                </div>
            </div>
            @endforeach<x-ad-slot type="rectangle" />
        </aside>
    </section>
    <section class="content-section mt-16 border-t border-line pt-8">
        <div class="section-head mb-5 flex items-end justify-between gap-4 border-b border-line pb-3">
            <h2>Lensa Kronika</h2>
            <a href="#">Jurnalisme Visual Hari Ini</a>
        </div>
        <div class="editor-grid grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($lensa as $item)
            <article class="editor-card rounded-xl border border-line bg-paper p-4 shadow-sm">
                <div class="mb-4 h-36 rounded-lg bg-paper-alt"></div>
                <h3><a href="{{ route('article.show', $item->slug) }}">{{ $item->title }}</a></h3>
                <p class="text-sm text-ink-soft">{{ $item->summary(100) }}</p>
            </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
