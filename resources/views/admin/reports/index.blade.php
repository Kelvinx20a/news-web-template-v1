@extends('layouts.admin')

@section('content')
@php
    $isArticles = $type === 'articles';
    $statusLabels = ['draft' => 'Draf', 'review' => 'Review', 'published' => 'Terbit', 'archived' => 'Arsip'];
@endphp
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="reportDownload({
        csvUrl: @js(route('admin.reports.csv', request()->query())),
        pdfUrl: @js(route('admin.reports.pdf', request()->query())),
    })"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">LAPORAN REDAKSI</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Laporan</h1>
            <p class="mt-1 text-sm text-ink-soft">Ringkasan artikel dan pengguna berdasarkan periode, status, dan pencarian.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button class="admin-btn admin-btn-ghost" type="button" @click="download('csv')" :disabled="busy !== ''" :aria-busy="(busy === 'csv').toString()">
                <svg x-show="!busy && !done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 20h16"/></svg>
                <svg class="animate-spin" x-show="busy === 'csv'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/></svg>
                <svg x-show="done === 'csv'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                <span x-text="label('csv')">Ekspor CSV</span>
            </button>
            <button class="admin-btn admin-btn-dark" type="button" @click="download('pdf')" :disabled="busy !== ''" :aria-busy="(busy === 'pdf').toString()">
                <svg x-show="!busy && !done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 20h16"/></svg>
                <svg class="animate-spin" x-show="busy === 'pdf'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/></svg>
                <svg x-show="done === 'pdf'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                <span x-text="label('pdf')">Unduh PDF</span>
            </button>
        </div>
    </div>

    <form class="grid gap-4 rounded-xl border border-line bg-paper p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-6" method="GET" action="{{ route('admin.reports.index') }}">
        <label class="field">
            <span>Jenis laporan</span>
            <select class="input" name="type">
                <option value="articles" @selected($isArticles)>Artikel</option>
                <option value="users" @selected(! $isArticles)>Pengguna</option>
            </select>
        </label>
        <label class="field">
            <span>Rentang waktu</span>
            <select class="input" name="rentang">
                <option value="" @selected(($rentang ?? '') === '')>Pilih rentang</option>
                <option value="today" @selected(($rentang ?? '') === 'today')>Hari ini</option>
                <option value="7d" @selected(($rentang ?? '') === '7d')>7 hari terakhir</option>
                <option value="30d" @selected(($rentang ?? '') === '30d')>30 hari terakhir</option>
                <option value="90d" @selected(($rentang ?? '') === '90d')>90 hari terakhir</option>
                <option value="1y" @selected(($rentang ?? '') === '1y')>1 tahun terakhir</option>
                <option value="all" @selected(($rentang ?? '') === 'all')>Semua waktu</option>
            </select>
        </label>
        @if($isArticles)
            <label class="field">
                <span>Status</span>
                <select class="input" name="status">
                    <option value="">Semua status</option>
                    @foreach($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(($status ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Pemilik</span>
                <select class="input" name="user_id">
                    <option value="">Semua pengguna</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) ($user_id ?? '') === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <label class="field">
                <span>Tipe akun</span>
                <select class="input" name="account_type">
                    <option value="">Semua tipe</option>
                    <option value="internal" @selected(($account_type ?? '') === 'internal')>Internal</option>
                    <option value="external" @selected(($account_type ?? '') === 'external')>Eksternal</option>
                </select>
            </label>
        @endif
        <label class="field">
            <span>Pencarian</span>
            <input class="input" name="q" value="{{ $q ?? '' }}" placeholder="{{ $isArticles ? 'Judul atau slug' : 'Nama atau email' }}">
        </label>
        <div class="flex items-end gap-2 lg:col-span-6">
            <button class="admin-btn admin-btn-dark" type="submit">Terapkan filter</button>
            <a class="admin-btn admin-btn-ghost" href="{{ route('admin.reports.index', ['type' => $type]) }}">Atur ulang</a>
        </div>
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach($summary as $label => $value)
            <span class="admin-badge">{{ ucfirst(str_replace('_', ' ', $label)) }}: <b>{{ $value }}</b></span>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="overflow-x-auto">
            <div class="min-w-[760px]">
                @if($isArticles)
                    <div class="grid grid-cols-[minmax(16rem,2fr)_9rem_9rem_9rem_9rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                        <span>Judul</span><span>Kategori</span><span>Penulis</span><span>Status</span><span>Dibuat</span>
                    </div>
                    @forelse($rows as $article)
                        <div class="admin-row grid grid-cols-[minmax(16rem,2fr)_9rem_9rem_9rem_9rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0">
                            <strong class="row-title truncate text-ink">{{ $article->title }}</strong>
                            <span class="text-ink-soft">{{ $article->channel?->name ?: '-' }}</span>
                            <span class="text-ink-soft">{{ $article->author?->name ?: '-' }}</span>
                            <span class="admin-badge">{{ $statusLabels[$article->status] ?? $article->status }}</span>
                            <span class="text-ink-soft">{{ $article->created_at?->format('d M Y') }}</span>
                        </div>
                    @empty
                        <p class="admin-empty">Tidak ada artikel pada filter ini.</p>
                    @endforelse
                @else
                    <div class="grid grid-cols-[minmax(14rem,2fr)_minmax(14rem,2fr)_9rem_9rem_9rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                        <span>Nama</span><span>Email</span><span>Peran</span><span>Tipe</span><span>Artikel</span>
                    </div>
                    @forelse($rows as $user)
                        <div class="admin-row grid grid-cols-[minmax(14rem,2fr)_minmax(14rem,2fr)_9rem_9rem_9rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0">
                            <strong class="row-title truncate text-ink">{{ $user->name }}</strong>
                            <span class="truncate text-ink-soft">{{ $user->email }}</span>
                            <span class="admin-badge">{{ $user->displayRole() }}</span>
                            <span class="text-ink-soft">{{ $user->isExternal() ? 'Eksternal' : 'Internal' }}</span>
                            <span class="text-ink-soft">{{ $user->articles_count }}</span>
                        </div>
                    @empty
                        <p class="admin-empty">Tidak ada pengguna pada filter ini.</p>
                    @endforelse
                @endif
            </div>
        </div>
        <div class="border-t border-line p-4">{{ $rows->links() }}</div>
    </section>
</div>
@endsection
