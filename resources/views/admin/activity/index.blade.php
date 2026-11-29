@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="activityLog()"
    @keydown.escape.window="detailOpen = false"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">MONITORING REDAKSI</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Riwayat Aktivitas</h1>
            <p class="mt-1 text-sm text-ink-soft">Seluruh tindakan tercatat lengkap dengan aktor, waktu, perangkat, dan perubahan nilai.</p>
        </div>
        <span class="admin-badge">{{ $logs->total() }} aktivitas</span>
    </div>

    <form method="GET" action="{{ route('admin.activity.index') }}" class="grid gap-3 rounded-xl border border-line bg-paper p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-6">
        <label class="field">
            <span>Cari</span>
            <input class="input" type="text" name="q" value="{{ request('q') }}" placeholder="Aktor, objek, atau keterangan" maxlength="120">
        </label>
        <label class="field">
            <span>Pengguna</span>
            <select class="input" name="user_id">
                <option value="">Semua pengguna</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }} &middot; {{ $user->email }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">
            <span>Aksi</span>
            <select class="input" name="action">
                <option value="">Semua aksi</option>
                @foreach($actions as $option)
                    <option value="{{ $option['value'] }}" @selected(request('action') === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">
            <span>Tipe akun</span>
            <select class="input" name="account_type">
                <option value="">Semua tipe</option>
                <option value="internal" @selected(request('account_type') === 'internal')>Internal</option>
                <option value="external" @selected(request('account_type') === 'external')>Eksternal</option>
            </select>
        </label>
        <label class="field">
            <span>Dari tanggal</span>
            <input class="input" type="date" name="date_from" value="{{ request('date_from') }}">
        </label>
        <label class="field">
            <span>Sampai tanggal</span>
            <input class="input" type="date" name="date_to" value="{{ request('date_to') }}">
        </label>
        <div class="flex items-end gap-2 lg:col-span-6">
            <button class="admin-btn admin-btn-dark" type="submit">Terapkan filter</button>
            @if(request()->hasAny(['q', 'user_id', 'action', 'account_type', 'date_from', 'date_to']))
                <a class="admin-btn admin-btn-ghost" href="{{ route('admin.activity.index') }}">Reset</a>
            @endif
        </div>
    </form>

    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="overflow-x-auto">
            <div class="min-w-[1040px]">
                <div class="grid grid-cols-[11rem_minmax(12rem,1.3fr)_minmax(14rem,1.6fr)_minmax(12rem,1.3fr)_11rem_6rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                    <span>Waktu</span><span>Aktor</span><span>Keterangan</span><span>Objek</span><span>Aksi</span><span class="text-right">Detail</span>
                </div>
                @forelse($logs as $log)
                    @php
                        $detail = [
                            'id' => $log->id,
                            'created_at' => $log->created_at?->format('d M Y H:i:s'),
                            'actor_name' => $log->actor_name,
                            'actor_role' => $log->actor_role,
                            'account_type' => $log->account_type === 'external' ? 'Eksternal' : 'Internal',
                            'action' => $actionLabels[$log->action] ?? $log->action,
                            'description' => $log->description,
                            'subject_label' => $log->subject_label ?: '-',
                            'ip_address' => $log->ip_address ?: '-',
                            'user_agent' => $log->user_agent ?: '-',
                            'changes' => $log->changed_fields ?: [],
                            'old_values' => $log->old_values ?: [],
                            'new_values' => $log->new_values ?: [],
                        ];
                    @endphp
                    <div class="admin-row grid grid-cols-[11rem_minmax(12rem,1.3fr)_minmax(14rem,1.6fr)_minmax(12rem,1.3fr)_11rem_6rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0">
                        <span class="text-xs text-ink-soft">{{ $log->created_at?->format('d M Y, H:i') }}</span>
                        <span class="flex min-w-0 flex-col">
                            <strong class="row-title truncate font-semibold text-ink">{{ $log->actor_name }}</strong>
                            <small class="text-[11px] text-ink-soft">{{ $log->actor_role }} &middot; {{ $log->account_type === 'external' ? 'Eksternal' : 'Internal' }}</small>
                        </span>
                        <span class="min-w-0">
                            <span class="admin-badge">{{ $actionLabels[$log->action] ?? $log->action }}</span>
                            <small class="mt-1 block truncate text-ink-soft" title="{{ $log->description }}">{{ $log->description }}</small>
                        </span>
                        <span class="truncate text-ink-soft">{{ $log->subject_label ?: '-' }}</span>
                        <span class="text-xs text-ink-soft">{{ $log->ip_address ?: '-' }}</span>
                        <span class="flex justify-end">
                            <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click="openDetail(@js($detail))">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                Detail
                            </button>
                        </span>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada aktivitas yang cocok dengan filter ini.</p>
                @endforelse
            </div>
        </div>
        <div class="border-t border-line p-4">{{ $logs->links() }}</div>
    </section>

    <div class="modal-overlay" x-show="detailOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="activity-detail-title">
        <div class="modal-backdrop" @click="detailOpen = false"></div>
        <div class="modal-panel modal-panel-lg max-w-3xl" x-show="detailOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">LOG AKTIVITAS #<span x-text="detail.id"></span></p>
                    <h2 id="activity-detail-title" class="modal-title" x-text="detail.action || 'Detail aktivitas'"></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="detailOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="modal-scroll space-y-5">
                <p class="text-sm leading-relaxed text-ink-soft" x-text="detail.description"></p>
                <div class="account-detail-grid">
                    <div class="account-detail"><span>Waktu</span><strong x-text="detail.created_at"></strong></div>
                    <div class="account-detail"><span>Aktor</span><strong x-text="detail.actor_name"></strong></div>
                    <div class="account-detail"><span>Peran</span><strong x-text="detail.actor_role"></strong></div>
                    <div class="account-detail"><span>Tipe akun</span><strong x-text="detail.account_type"></strong></div>
                    <div class="account-detail"><span>Objek</span><strong x-text="detail.subject_label"></strong></div>
                    <div class="account-detail"><span>Alamat IP</span><strong x-text="detail.ip_address"></strong></div>
                </div>
                <div class="account-detail"><span>Perangkat</span><strong class="break-words font-normal" x-text="detail.user_agent"></strong></div>

                <template x-if="detail.changes && detail.changes.length">
                    <div class="overflow-hidden rounded-lg border border-line">
                        <p class="border-b border-line bg-paper-alt px-3 py-2 text-xs font-bold uppercase tracking-wide text-ink-soft">Perubahan nilai</p>
                        <div class="divide-y divide-line">
                            <template x-for="(change, index) in detail.changes" :key="index">
                                <div class="grid gap-1 px-3 py-2 text-sm sm:grid-cols-[10rem_1fr_1.2fr]">
                                    <strong class="text-ink" x-text="change.field"></strong>
                                    <span class="text-ink-soft"><del x-text="change.old"></del></span>
                                    <span class="font-semibold text-accent" x-text="change.new"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="!detail.changes || !detail.changes.length">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="overflow-hidden rounded-lg border border-line">
                            <p class="border-b border-line bg-paper-alt px-3 py-2 text-xs font-bold uppercase tracking-wide text-ink-soft">Nilai sebelumnya</p>
                            <div class="divide-y divide-line">
                                <template x-for="(value, key) in detail.old_values" :key="key">
                                    <div class="flex justify-between gap-3 px-3 py-2 text-sm"><span class="text-ink-soft" x-text="key"></span><span class="text-right text-ink" x-text="value"></span></div>
                                </template>
                                <p x-show="!Object.keys(detail.old_values || {}).length" class="px-3 py-2 text-sm text-ink-soft">Tidak ada data</p>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-line">
                            <p class="border-b border-line bg-paper-alt px-3 py-2 text-xs font-bold uppercase tracking-wide text-ink-soft">Nilai setelahnya</p>
                            <div class="divide-y divide-line">
                                <template x-for="(value, key) in detail.new_values" :key="key">
                                    <div class="flex justify-between gap-3 px-3 py-2 text-sm"><span class="text-ink-soft" x-text="key"></span><span class="text-right text-ink" x-text="value"></span></div>
                                </template>
                                <p x-show="!Object.keys(detail.new_values || {}).length" class="px-3 py-2 text-sm text-ink-soft">Tidak ada data</p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            <div class="modal-foot">
                <span class="shortcut-hint">Tekan <kbd>Esc</kbd> untuk menutup</span>
                <button class="admin-btn admin-btn-dark" type="button" @click="detailOpen = false">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
