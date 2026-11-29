@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-7xl space-y-8 p-6 lg:p-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PANEL REDAKSI</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Dashboard</h1>
        </div>
        <a class="admin-btn admin-btn-dark" href="{{ route('admin.articles.create') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
            Artikel Baru
        </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Draf</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $drafts }}</strong>
        </div>
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Menunggu Tinjauan</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $reviews }}</strong>
        </div>
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Artikel Terbit</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $published }}</strong>
        </div>
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Total Artikel</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $total }}</strong>
        </div>
    </div>

    {{-- Ringkasan lintas modul sesuai hak akses --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Notifikasi belum dibaca</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $unreadCount }}</strong>
        </div>
        @if($canManageBreaking)
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Breaking News</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $breakingCount }}</strong>
            </div>
        @endif
        @if($canManageContent)
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Total Video</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $videoTotal }}</strong>
            </div>
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Iklan Aktif</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $adStats['active'] }} / {{ $adStats['total'] }}</strong>
            </div>
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Tayangan Iklan</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ number_format($adStats['impressions']) }}</strong>
            </div>
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Klik Iklan</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ number_format($adStats['clicks']) }}</strong>
            </div>
        @endif
        @if($isAdmin)
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Total Pengguna</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $userStats['total'] }}</strong>
            </div>
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Pengguna Aktif</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $userStats['active'] }}</strong>
            </div>
            <div class="stat-card">
                <span class="text-xs text-ink-soft">Internal / Eksternal</span>
                <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $userStats['internal'] }} / {{ $userStats['external'] }}</strong>
            </div>
        @endif
    </div>

    {{-- Visualisasi ringkas: SVG/CSS murni --}}
    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-line bg-paper p-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">TREN 7 HARI</p>
                    <h2 class="mt-1 font-serif text-xl font-bold text-ink">{{ $isAdmin ? 'Aktivitas Redaksi' : 'Aktivitas Anda' }}</h2>
                </div>
                <span class="text-xs text-ink-soft">{{ $activitySeries->sum('total') }} aktivitas</span>
            </div>
            @php
                $maxActivity = max(1, (int) $activitySeries->max('total'));
            @endphp
            <svg class="mt-4 h-44 w-full" viewBox="0 0 560 150" role="img" aria-label="Grafik aktivitas tujuh hari terakhir">
                <line x1="16" y1="120" x2="544" y2="120" stroke="var(--line)" stroke-width="1"/>
                @foreach($activitySeries as $point)
                    @php
                        $height = (int) round(($point['total'] / $maxActivity) * 92);
                        $x = 28 + $loop->index * 78;
                        $y = 120 - max(3, $height);
                    @endphp
                    <rect x="{{ $x }}" y="{{ $y }}" width="52" height="{{ 120 - $y }}" rx="4" fill="var(--accent)" opacity="0.85"/>
                    <text x="{{ $x + 26 }}" y="{{ $y - 6 }}" text-anchor="middle" font-size="11" font-weight="700" fill="var(--ink)">{{ $point['total'] }}</text>
                    <text x="{{ $x + 26 }}" y="140" text-anchor="middle" font-size="11" fill="var(--ink-soft)">{{ $point['label'] }}</text>
                @endforeach
            </svg>
        </section>

        <section class="rounded-xl border border-line bg-paper p-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">KONTEN</p>
                    <h2 class="mt-1 font-serif text-xl font-bold text-ink">Distribusi Artikel</h2>
                </div>
                <span class="text-xs text-ink-soft">{{ $articleTotal }} artikel</span>
            </div>
            @php
                $statusLabels = [
                    'draft' => 'Draf',
                    'review' => 'Menunggu tinjauan',
                    'published' => 'Terbit',
                    'archived' => 'Arsip',
                ];
            @endphp
            <div class="mt-4 space-y-3">
                @foreach($articleStatusCounts as $status => $count)
                    @php $percent = $articleTotal > 0 ? (int) round(($count / $articleTotal) * 100) : 0; @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-ink">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                            <strong class="text-ink">{{ $count }} &middot; {{ $percent }}%</strong>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-paper-alt">
                            <div class="h-full rounded-full bg-accent" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @if($canManageContent)
            <section class="rounded-xl border border-line bg-paper p-5 shadow-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">VIDEO</p>
                        <h2 class="mt-1 font-serif text-xl font-bold text-ink">Distribusi per Kategori</h2>
                    </div>
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.videos.index') }}">Lihat semua</a>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse($videoCategories as $category)
                        @php $percent = $videoTotal > 0 ? (int) round(($category->videos_count / $videoTotal) * 100) : 0; @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-ink">{{ $category->name }}</span>
                                <strong class="text-ink">{{ $category->videos_count }} &middot; {{ $percent }}%</strong>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-paper-alt">
                                <div class="h-full rounded-full bg-accent" style="width: {{ $percent }}%; background-color: {{ $category->color ?: 'var(--accent)' }}"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-soft">Belum ada kategori video.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-line bg-paper p-5 shadow-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">IKLAN</p>
                        <h2 class="mt-1 font-serif text-xl font-bold text-ink">Slot &amp; Kinerja</h2>
                    </div>
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.ads.index') }}">Lihat semua</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[420px] text-sm">
                        <thead class="border-b border-line text-left text-xs font-bold uppercase tracking-wide text-ink-soft">
                            <tr><th class="py-2">Slot</th><th class="py-2 text-right">Iklan</th><th class="py-2 text-right">Aktif</th><th class="py-2 text-right">Tayangan</th><th class="py-2 text-right">Klik</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($adSlots as $slot)
                                <tr>
                                    <td class="py-2 font-semibold text-ink">{{ ucfirst($slot->slot) }}</td>
                                    <td class="py-2 text-right text-ink-soft">{{ $slot->total }}</td>
                                    <td class="py-2 text-right text-ink-soft">{{ $slot->active }}</td>
                                    <td class="py-2 text-right text-ink-soft">{{ number_format($slot->impressions) }}</td>
                                    <td class="py-2 text-right text-ink-soft">{{ number_format($slot->clicks) }}</td>
                                </tr>
                            @empty
                                <tr><td class="py-3 text-ink-soft" colspan="5">Belum ada iklan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2>Artikel Terbaru</h2>
            <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.articles.index') }}">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <div class="min-w-[760px]">
                <div class="grid grid-cols-[minmax(16rem,2fr)_8rem_9rem_7.5rem_6rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                    <span>Judul</span><span>Kanal</span><span>Penulis</span><span>Status</span><span>Aksi</span>
                </div>
                @forelse($recent as $article)
                    <div
                        class="admin-row grid grid-cols-[minmax(16rem,2fr)_8rem_9rem_7.5rem_6rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0"
                        tabindex="0"
                        role="button"
                        aria-label="Ubah artikel {{ $article->title }}"
                        @click="window.location = @js(route('admin.articles.edit', $article))"
                        @keydown.enter.prevent="window.location = @js(route('admin.articles.edit', $article))"
                    >
                        <strong class="row-title font-semibold text-ink">{{ $article->title }}</strong>
                        <span class="text-ink-soft">{{ $article->channel->name }}</span>
                        <span class="truncate text-ink-soft">{{ $article->author->name }}</span>
                        <span class="status-pill status-{{ $article->status }}">{{ ucfirst($article->status) }}</span>
                        <span class="flex">
                            <a class="admin-btn admin-btn-sm admin-btn-soft-blue" href="{{ route('admin.articles.edit', $article) }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                Ubah
                            </a>
                        </span>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada artikel.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Ringkasan konten terbaru per modul --}}
    <div class="grid gap-6 xl:grid-cols-2">
        @if($canManageBreaking)
            <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <h2 class="font-serif text-lg font-bold text-ink">Breaking News Terbaru</h2>
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.breaking-news.index') }}">Lihat semua</a>
                </div>
                <div class="divide-y divide-line">
                    @forelse($breakingNews as $item)
                        <div class="admin-row flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <strong class="row-title min-w-0 truncate font-semibold text-ink">{{ $item->title }}</strong>
                            <span class="flex-none text-xs text-ink-soft">#{{ (int) $item->sort_order }} &middot; {{ $item->created_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="admin-empty">Belum ada Breaking News.</p>
                    @endforelse
                </div>
            </section>
        @endif

        @if($canManageContent)
            <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <h2 class="font-serif text-lg font-bold text-ink">Video Terbaru</h2>
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.videos.index') }}">Lihat semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[420px] text-sm">
                        <thead class="border-b border-line text-left text-xs font-bold uppercase tracking-wide text-ink-soft">
                            <tr><th class="px-5 py-2">Judul</th><th class="py-2">Kategori</th><th class="py-2">Waktu</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($videos as $video)
                                <tr class="admin-row">
                                    <td class="px-5 py-3">
                                        <a class="row-title font-semibold text-ink hover:text-accent hover:underline" href="{{ route('admin.videos.edit', $video) }}">{{ $video->title }}</a>
                                    </td>
                                    <td class="py-3 text-ink-soft">{{ $video->category?->name ?? '-' }}</td>
                                    <td class="py-3 text-xs text-ink-soft">{{ ($video->published_at ?: $video->created_at)?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td class="px-5 py-3 text-ink-soft" colspan="3">Belum ada video.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <h2 class="font-serif text-lg font-bold text-ink">Iklan Terbaru</h2>
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.ads.index') }}">Lihat semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[420px] text-sm">
                        <thead class="border-b border-line text-left text-xs font-bold uppercase tracking-wide text-ink-soft">
                            <tr><th class="px-5 py-2">Nama</th><th class="py-2">Slot</th><th class="py-2">Status</th><th class="py-2 text-right">Klik</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($ads as $ad)
                                <tr class="admin-row">
                                    <td class="px-5 py-3">
                                        <a class="row-title font-semibold text-ink hover:text-accent hover:underline" href="{{ route('admin.ads.edit', $ad) }}">{{ $ad->name }}</a>
                                    </td>
                                    <td class="py-3 text-ink-soft">{{ ucfirst($ad->slot) }}</td>
                                    <td class="py-3"><span class="status-pill {{ $ad->is_active ? 'is-on' : 'is-off' }}">{{ $ad->status_label }}</span></td>
                                    <td class="py-3 text-right text-ink-soft">{{ number_format($ad->clicks) }}</td>
                                </tr>
                            @empty
                                <tr><td class="px-5 py-3 text-ink-soft" colspan="4">Belum ada iklan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-serif text-lg font-bold text-ink">{{ $isAdmin ? 'Aktivitas Terbaru' : 'Aktivitas Anda' }}</h2>
                @if($isAdmin)
                    <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.activity.index') }}">Lihat semua</a>
                @endif
            </div>
            <div class="divide-y divide-line">
                @forelse($activityRecent as $log)
                    <div class="px-5 py-3 text-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <strong class="font-semibold text-ink">{{ ucfirst(str_replace('_', ' ', $log->action)) }}</strong>
                            <time class="text-xs text-ink-soft">{{ $log->created_at?->diffForHumans() }}</time>
                        </div>
                        <p class="mt-1 line-clamp-2 text-ink-soft">{{ $log->description }}</p>
                        <p class="mt-1 text-xs text-ink-soft">{{ $log->actor_name }} &middot; {{ $log->actor_role }}@if($log->subject_label) &middot; {{ $log->subject_label }}@endif</p>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada aktivitas.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-serif text-lg font-bold text-ink">Notifikasi Terbaru</h2>
                <a class="text-sm font-semibold text-accent hover:underline" href="{{ route('admin.notifications.index') }}">Lihat semua</a>
            </div>
            <div class="space-y-3 p-5">
                @forelse($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $rawUrl = $data['url'] ?? null;
                        $isInternalLink = auth()->user()->isInternal()
                            && is_string($rawUrl)
                            && $rawUrl !== ''
                            && str_starts_with($rawUrl, url('/'));
                        $detailUrl = $isInternalLink
                            ? $rawUrl
                            : route('admin.notifications.index').'#notifikasi-'.$notification->id;
                    @endphp
                    <div class="notification-page-item {{ $notification->read_at === null ? 'is-unread' : '' }}">
                        @if($notification->read_at === null)
                            <span class="notification-dot" aria-hidden="true"></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ $data['area'] ?? 'Panel Redaksi' }}</span>
                                <time class="text-xs text-ink-soft">{{ $notification->created_at?->diffForHumans() }}</time>
                            </div>
                            <a class="mt-1 block font-semibold text-ink hover:text-accent hover:underline" href="{{ $detailUrl }}">{{ $data['action'] ?? $notification->title }}</a>
                            <p class="mt-1 line-clamp-2 text-sm text-ink-soft">{{ $notification->message }}</p>
                        </div>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada notifikasi.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
