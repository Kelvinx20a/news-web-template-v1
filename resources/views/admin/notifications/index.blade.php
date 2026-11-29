@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PANEL REDAKSI</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Notifikasi</h1>
            <p class="mt-1 text-sm text-ink-soft">Riwayat perubahan dan aktivitas yang relevan dengan ruang kerja Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="admin-badge">{{ $unreadCount }} belum dibaca</span>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                    @csrf
                    <button class="admin-btn admin-btn-dark" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Belum dibaca</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $unreadCount }}</strong>
        </div>
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Ditampilkan</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $notifications->total() }}</strong>
        </div>
        <div class="stat-card">
            <span class="text-xs text-ink-soft">Halaman</span>
            <strong class="mt-2 block font-serif text-3xl font-bold text-ink">{{ $notifications->currentPage() }} / {{ $notifications->lastPage() }}</strong>
        </div>
    </div>

    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <h2 class="font-serif text-xl font-bold text-ink">Daftar Notifikasi</h2>
            <div class="notification-filters">
                <a class="admin-btn admin-btn-sm {{ $filter === 'all' ? 'admin-btn-dark' : 'admin-btn-ghost' }}" href="{{ route('admin.notifications.index') }}">Semua</a>
                <a class="admin-btn admin-btn-sm {{ $filter === 'unread' ? 'admin-btn-dark' : 'admin-btn-ghost' }}" href="{{ route('admin.notifications.index', ['filter' => 'unread']) }}">Belum dibaca</a>
            </div>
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
                    $changes = ! empty($data['changed_fields']) && is_array($data['changed_fields'])
                        ? array_slice($data['changed_fields'], 0, 3)
                        : [];
                    $hiddenChanges = max(0, (int) ($data['changes_count'] ?? count($changes)) - count($changes));
                @endphp
                <article class="notification-page-item {{ $notification->read_at === null ? 'is-unread' : '' }}" id="notifikasi-{{ $notification->id }}">
                    @if($notification->read_at === null)
                        <span class="notification-dot" aria-hidden="true"></span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-wide text-ink-soft">
                                <span class="admin-badge">{{ $data['area'] ?? 'Panel Redaksi' }}</span>
                                @if(! empty($data['subject']))
                                    <span>&middot; {{ $data['subject'] }}</span>
                                @endif
                            </div>
                            <time class="text-xs text-ink-soft" datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->diffForHumans() }}</time>
                        </div>

                        <h3 class="mt-2 font-semibold text-ink">{{ $data['action'] ?? $notification->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-ink-soft">{{ $notification->message }}</p>

                        @if(! empty($data['actor']))
                            <p class="mt-1 text-xs text-ink-soft">
                                Oleh <strong class="font-semibold text-ink">{{ $data['actor'] }}</strong>
                                @if(! empty($data['actor_role'])) &middot; {{ $data['actor_role'] }} @endif
                            </p>
                        @endif

                        @if($changes !== [])
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($changes as $change)
                                    @if(is_array($change))
                                        <span class="inline-flex max-w-full flex-wrap items-center gap-1 rounded-md border border-line bg-paper-alt px-2 py-1 text-[11px]">
                                            <b class="text-ink">{{ \Illuminate\Support\Str::limit((string) ($change['field'] ?? 'Perubahan'), 24) }}</b>
                                            <del class="text-ink-soft">{{ \Illuminate\Support\Str::limit((string) ($change['old'] ?? '-'), 28) }}</del>
                                            <span class="text-ink-soft" aria-hidden="true">&rarr;</span>
                                            <strong class="text-accent">{{ \Illuminate\Support\Str::limit((string) ($change['new'] ?? '-'), 28) }}</strong>
                                        </span>
                                    @endif
                                @endforeach
                                @if($hiddenChanges > 0 && ! str_contains($notification->message, 'perubahan lain'))
                                    <span class="inline-flex items-center rounded-md bg-paper-alt px-2 py-1 text-[11px] font-semibold text-ink-soft">+{{ $hiddenChanges }} perubahan lain</span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <a class="text-sm font-semibold text-accent hover:underline" href="{{ $detailUrl }}">Lihat detail &rarr;</a>
                            @if($notification->read_at === null)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                    @csrf
                                    <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="submit">Tandai dibaca</button>
                                </form>
                            @else
                                <span class="text-xs text-ink-soft">Dibaca {{ $notification->read_at?->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="admin-empty">
                    {{ $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' }}
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="border-t border-line p-4">{{ $notifications->links() }}</div>
        @endif
    </section>
</div>
@endsection
