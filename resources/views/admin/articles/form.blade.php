@extends('layouts.admin')
@section('content')
@php
    $currentStatus = old('status', $article->status ?: 'draft');
    if ($canManageStatus && !in_array($currentStatus, array_column($statusOptions, 'value'), true)) {
        $currentStatus = $statusOptions[0]['value'] ?? 'draft';
    }
    $currentStatusMeta = collect($statusOptions)->firstWhere('value', $currentStatus);
@endphp
<div
    class="mx-auto max-w-4xl space-y-6 p-6 lg:p-8"
    x-data="articleFormSelect({
        channels: @js($channels->map(fn ($channel) => ['id' => (string) $channel->id, 'name' => $channel->name, 'is_default' => (bool) $channel->is_default])->values()),
        authors: @js($authors->map(fn ($author) => ['id' => (string) $author->id, 'name' => $author->name, 'avatar_url' => $author->avatar_url, 'initials' => $author->initials])->values()),
        statuses: @js($statusOptions),
        channelAction: @js(route('admin.channels.store')),
        channelBaseAction: @js(url('/admin/kategori')),
        canManageChannels: @js($canManageChannels),
        channel_id: @js((string) old('channel_id', $article->channel_id)),
        author_id: @js((string) old('author_id', $article->author_id)),
        status: @js($currentStatus)
    })"
    @keydown.escape.window="handleEscape()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div><p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PENGELOLAAN KONTEN</p><h1 class="mt-2 font-serif text-4xl font-bold text-ink">{{ $article->exists ? 'Ubah Artikel' : 'Artikel Baru' }}</h1></div>
    <form class="grid gap-5 rounded-2xl border border-line bg-paper p-6 shadow-sm" x-ref="articleForm" method="POST" enctype="multipart/form-data" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
        @csrf @if($article->exists) @method('PUT') @endif
        @if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <label class="grid gap-2 text-sm font-semibold">Judul<input class="rounded-lg border border-line bg-paper-alt px-4 py-3 font-normal outline-none focus:border-accent focus:ring-2 focus:ring-accent-soft" name="title" value="{{ old('title', $article->title) }}" required></label>
        <label class="grid gap-2 text-sm font-semibold">Foto <span class="font-normal text-ink-soft">JPG, PNG, WebP &middot; pilih beberapa file &middot; video dikelola di menu Video</span><input class="rounded-lg border border-dashed border-line bg-paper-alt p-3 text-sm" type="file" name="media[]" multiple accept="image/jpeg,image/png,image/webp"></label>
        <label class="grid gap-2 text-sm font-semibold">Isi Artikel<textarea class="body-editor" name="body" required>{{ old('body', $article->body) }}</textarea></label>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="field dropdown" @click.outside="channelOpen = false">
                <span>Kategori <i class="req">*</i></span>
                <input type="hidden" name="channel_id" x-model="channel_id" required>
                <button class="select-trigger" type="button" @click="channelOpen = !channelOpen; authorOpen = false; statusOpen = false" :aria-expanded="channelOpen">
                    <span :class="!currentChannel() && 'placeholder'" x-text="currentChannel()?.name || 'Pilih kategori'"></span>
                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="dropdown-menu" x-show="channelOpen" x-cloak>
                    <p class="dropdown-label">PILIH KATEGORI</p>
                    <template x-for="channel in channels" :key="channel.id">
                        <div class="channel-option" :class="String(channel_id) === String(channel.id) && 'is-selected'">
                            <button class="dropdown-option channel-option-main" type="button" @click="chooseChannel(channel.id)">
                                <span class="flex-1" x-text="channel.name"></span>
                                <svg x-show="String(channel_id) === String(channel.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                            </button>
                            <span class="channel-lock" x-show="channel.is_default" title="Kategori default tidak dapat dihapus" aria-label="Kategori default">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            </span>
                            <button class="channel-delete" type="button" x-show="canManageChannels && !channel.is_default" title="Hapus kategori" aria-label="Hapus kategori" @click.stop="askDeleteChannel(channel)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                            </button>
                        </div>
                    </template>
                    <div class="dropdown-manage" x-show="canManageChannels" x-cloak>
                        <div class="dropdown-manage-copy">
                            <strong>Kategori dinamis</strong>
                            <small>Kategori baru otomatis tampil di navbar.</small>
                        </div>
                        <button class="dropdown-manage-add" type="button" @click="openChannelModal()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            Tambah
                        </button>
                    </div>
                </div>
            </div>
            <div class="field dropdown" @click.outside="authorOpen = false">
                <span>Penulis <i class="req">*</i></span>
                <input type="hidden" name="author_id" x-model="author_id" required>
                <button class="select-trigger" type="button" @click="authorOpen = !authorOpen; channelOpen = false; statusOpen = false" :aria-expanded="authorOpen">
                    <template x-if="currentAuthor()">
                        <span class="flex items-center gap-2">
                            <span class="avatar">
                                <img x-show="currentAuthor().avatar_url" :src="currentAuthor().avatar_url" alt="">
                                <span x-show="!currentAuthor().avatar_url" x-text="currentAuthor().initials"></span>
                            </span>
                            <span x-text="currentAuthor().name"></span>
                        </span>
                    </template>
                    <template x-if="!currentAuthor()">
                        <span class="placeholder">Pilih penulis</span>
                    </template>
                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="dropdown-menu" x-show="authorOpen" x-cloak>
                    <template x-for="author in authors" :key="author.id">
                        <button class="dropdown-option" type="button" :class="String(author_id) === String(author.id) && 'is-selected'" @click="chooseAuthor(author.id)">
                            <span class="avatar">
                                <img x-show="author.avatar_url" :src="author.avatar_url" alt="">
                                <span x-show="!author.avatar_url" x-text="author.initials"></span>
                            </span>
                            <span class="flex-1" x-text="author.name"></span>
                            <svg x-show="String(author_id) === String(author.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                        </button>
                    </template>
                </div>
            </div>
        </div>
        @if($canManageStatus)
            <div class="field dropdown drop-up" @click.outside="statusOpen = false">
                <span>Status Artikel <i class="req">*</i></span>
                <input type="hidden" name="status" x-model="status" required>
                <button class="select-trigger" type="button" @click="statusOpen = !statusOpen; channelOpen = false; authorOpen = false" :aria-expanded="statusOpen">
                    <span :class="!currentStatus() && 'placeholder'" x-text="currentStatus()?.label || 'Pilih status'"></span>
                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="dropdown-menu" x-show="statusOpen" x-cloak>
                    <template x-for="statusOption in statuses" :key="statusOption.value">
                        <button class="dropdown-option" type="button" :class="status === statusOption.value && 'is-selected'" @click="chooseStatus(statusOption.value)">
                            <span class="flex-1" x-text="statusOption.label"></span>
                            <svg x-show="status === statusOption.value" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                        </button>
                    </template>
                </div>
                <span class="text-xs font-normal text-ink-soft" x-show="currentStatus()?.hint" x-text="currentStatus()?.hint"></span>
            </div>
        @endif
        @include('admin.articles.partials.editorial-flags', ['article' => $article, 'canManageEditorialFlags' => $canManageEditorialFlags])
        @include('admin.articles.partials.translation-fields', ['translations' => $translations])
        <div class="flex justify-end border-t border-line pt-5"><button class="rounded-lg bg-ink px-5 py-3 text-sm font-bold text-paper hover:bg-accent" type="submit">{{ $currentStatusMeta['action'] ?? ($article->exists ? 'Simpan Perubahan' : 'Simpan Draf') }}</button></div>
    </form>

    {{-- Modal konfirmasi hapus kategori --}}
    <div class="modal-overlay modal-overlay--top" x-show="confirmDeleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="form-list-delete-title">
        <div class="modal-backdrop" @click="cancelDeleteList()"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="confirmDeleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="cancelDeleteList()">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="form-list-delete-title" class="mt-4 font-serif text-2xl font-bold text-ink">Hapus kategori?</h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="pendingDelete?.message || ''"></p>
            <p class="form-error mt-2" x-show="pendingDelete?.error" x-text="pendingDelete?.error" x-cloak></p>
            <div class="mt-6 flex justify-center gap-3">
                <button class="admin-btn admin-btn-ghost" type="button" @click="cancelDeleteList()">Batal</button>
                <button class="admin-btn admin-btn-danger" type="button" @click="confirmDeleteList()" :disabled="deletingList">
                    <span x-show="!deletingList">Hapus</span>
                    <span x-show="deletingList" x-cloak>Menghapus...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal tambah kategori --}}
    <div class="modal-overlay modal-overlay--top" x-show="channelModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="form-channel-modal-title">
        <div class="modal-backdrop" @click="channelModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="channelModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">KATEGORI</p>
                    <h2 id="form-channel-modal-title" class="modal-title">Tambah Kategori</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="channelModalOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <form class="grid gap-3 p-6" @submit.prevent="addChannel()">
                <label class="field">
                    <span>Nama kategori <i class="req">*</i></span>
                    <input class="input" x-ref="newChannel" x-model="channelName" placeholder="Contoh: Budaya" required>
                </label>
                <p class="section-hint">Kategori baru langsung dipilih dan tampil di navbar publik.</p>
                <p class="form-error" x-show="channelError" x-text="channelError" x-cloak></p>
            </form>
            <div class="flex justify-end gap-3 border-t border-line px-6 py-4">
                <button class="admin-btn admin-btn-ghost" type="button" @click="channelModalOpen = false">Batal</button>
                <button class="admin-btn admin-btn-dark" type="button" @click="addChannel()" :disabled="channelSaving || !channelName.trim()">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endsection
