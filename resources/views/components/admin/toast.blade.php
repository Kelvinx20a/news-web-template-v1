@props([
    'type' => 'created',
    'area' => 'Sistem',
    'title' => 'Berhasil',
    'message' => '',
    'details' => [],
    'undoAction' => null,
    'undoLabel' => 'Pulihkan data ini',
    'duration' => 9000,
    'delay' => 1500,
])

@php
    $detailRows = is_array($details) ? array_values($details) : [];
@endphp

<div class="admin-toast-stack">
    <div
        class="admin-toast admin-toast--{{ $type }}"
        x-cloak
        x-data="adminToast({{ (int) $duration }}, {{ (int) $delay }})"
        @mouseenter="pause()"
        @mouseleave="resume()"
        @focusin="pause()"
        @focusout="resume()"
        @keydown.escape.window="close()"
        @admin-hide-toast.window="close()"
        x-show="show"
        x-transition:enter="admin-toast-enter"
        x-transition:leave="admin-toast-leave"
        role="status"
        aria-live="polite"
    >
        <div class="admin-toast-main">
            <span class="admin-toast-icon" aria-hidden="true">
                @switch($type)
                    @case('created')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Z"/><path d="M14 3v6h6M12 12v5M9.5 14.5h5"/></svg>
                        @break
                    @case('updated')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                        @break
                    @case('deleted')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/><path d="M10 11v5M14 11v5"/></svg>
                        @break
                    @case('restored')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                        @break
                    @case('published')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7Z"/></svg>
                        @break
                    @case('review')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        @break
                    @case('archived')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8M10 12h4"/></svg>
                        @break
                    @case('draft')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                        @break
                    @default
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg>
                @endswitch
            </span>
            <div class="admin-toast-copy">
                <div class="admin-toast-meta">
                    <span class="admin-toast-area">{{ $area }}</span>
                    <span class="admin-toast-dot"></span>
                    <time>{{ now()->format('H:i') }}</time>
                    <span class="admin-toast-hint">Arahkan kursor untuk jeda</span>
                </div>
                <strong>{{ $title }}</strong>
                <span class="admin-toast-message">{{ $message }}</span>
            </div>
            <button class="admin-toast-close" type="button" @click="close()" aria-label="Tutup notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        @if($detailRows !== [])
            <div class="admin-toast-details">
                @foreach(array_slice($detailRows, 0, 4) as $change)
                    <div class="admin-toast-detail">
                        <span class="admin-toast-detail-field">{{ $change['field'] ?? 'Perubahan' }}</span>
                        <span class="admin-toast-detail-values">
                            <del>{{ $change['old'] ?? '-' }}</del>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            <b>{{ $change['new'] ?? '-' }}</b>
                        </span>
                    </div>
                @endforeach
                @if(count($detailRows) > 4)
                    <p class="admin-toast-detail-more">+ {{ count($detailRows) - 4 }} perubahan lain tercatat di riwayat aktivitas.</p>
                @endif
            </div>
        @endif
        @if($undoAction)
            <form class="admin-toast-action" method="POST" action="{{ $undoAction }}">
                @csrf
                <button class="admin-toast-cta" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    Urungkan
                    <small>{{ $undoLabel }}</small>
                </button>
            </form>
        @endif
        <div class="admin-toast-progress" aria-hidden="true">
            <span :style="`--toast-duration: ${duration}ms; animation-play-state: ${!show || paused ? 'paused' : 'running'}`"></span>
        </div>
    </div>
</div>
