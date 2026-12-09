@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="articleManager({
        storeAction: @js(route('admin.articles.store')),
        baseAction: @js(url('/admin/artikel')),
        firstChannel: @js((string) $channels->first()?->id),
        firstAuthor: @js((string) $authors->first()?->id),
        channels: @js($channels->map(fn ($channel) => [
            'id' => (string) $channel->id,
            'name' => $channel->name,
            'is_default' => (bool) $channel->is_default,
            'placement' => $channel->homepagePlacement(),
            'group' => $channel->isArchive() ? 'ARSIP' : ($channel->is_default ? 'SECTION BERANDA' : 'KATEGORI TAMBAHAN'),
        ])->values()),
        filterChannel: @js((string) request('channel_id', '')),
        filterStatus: @js((string) request('status', '')),
        initialOpen: @js(request()->has('create') ? 'create' : (request()->filled('edit') ? 'edit' : '')),
        initialEdit: @js(($initialEdit ? collect([$initialEdit]) : collect())->map(function ($article) {
            $translations = $article->translations->keyBy('locale');
            return [
                'id' => $article->id, 'title' => $article->title, 'body' => $article->body,
                'image_caption' => $article->image_caption, 'keywords' => $article->keywords,
                'channel_id' => $article->channel_id, 'author_id' => $article->author_id,
                'image_url' => $article->image_url, 'status' => $article->status,
                'is_featured' => (bool) $article->is_featured, 'is_editors_pick' => (bool) $article->is_editors_pick,
                'is_opinion' => (bool) $article->is_opinion, 'show_in_lensa' => (bool) $article->show_in_lensa,
                'translations' => collect(['en', 'zh'])->mapWithKeys(fn ($locale) => [$locale => [
                    'title' => (string) ($translations->get($locale)->title ?? ''),
                    'body' => (string) ($translations->get($locale)->body ?? ''),
                    'is_ready' => (bool) ($translations->get($locale)->is_ready ?? false),
                ]])->all(), 'media' => [],
            ];
        })->first()),
        channelAction: @js(route('admin.channels.store')),
        channelBaseAction: @js(url('/admin/kategori')),
        canManageChannels: @js($canManageChannels),
        imageUploadAction: @js(route('admin.media.upload')),
        authors: @js($authors->map(fn ($author) => [
            'id' => $author->id,
            'name' => $author->name,
            'avatar_url' => $author->avatar_url,
            'initials' => $author->initials,
        ])->values()),
        tags: @js($tags->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name])->values()),
        keywordAction: @js(route('admin.tags.store')),
        statuses: @js($statusOptions),
        canManageStatus: @js($canManageStatus),
        canManageEditorialFlags: @js($canManageEditorialFlags),
        canDeleteArticles: @js($canDeleteArticles),
        canManageKeywords: @js($canManageChannels)
    })"
    @keydown.escape.window="handleEscape()"
    @keydown.ctrl.enter.window.prevent="submitForm()"
    @keydown.meta.enter.window.prevent="submitForm()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PENGELOLAAN KONTEN</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Artikel</h1>
        </div>
        <button class="admin-btn admin-btn-dark" type="button" @click="openCreate()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
            Artikel Baru
        </button>
    </div>

    <form class="admin-filter-bar admin-filter-bar-article" method="GET" x-ref="filterForm">
        <x-admin.search class="admin-search-article" value="{{ request('q') }}" placeholder="Cari judul artikel..." label="Cari judul artikel" />
        <x-admin.filter-select
            name="channel_id"
            model="filterChannel"
            open="filterChannelOpen"
            kind="channel"
            label="Filter kategori"
            all-label="Semua kategori"
            width="lg:w-52"
            :options="$channels->map(fn ($channel) => ['value' => (string) $channel->id, 'label' => $channel->name])->values()->all()"
        />
        <x-admin.filter-select
            name="status"
            model="filterStatus"
            open="filterStatusOpen"
            kind="status"
            label="Filter status"
            all-label="Semua status"
            width="lg:w-44 admin-filter-status"
            :options="collect($statusOptions)->map(fn ($status) => ['value' => $status['value'], 'label' => $status['label']])->values()->all()"
        />
    </form>

    <x-admin.bulk
        :action="route('admin.articles.bulkDestroy')"
        :clear-action="route('admin.articles.clear')"
        :ids="$articles->getCollection()->pluck('id')"
        label="artikel"
        :total="$articles->total()"
    >
    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="overflow-x-auto">
            <div class="min-w-[880px]">
                <div class="grid grid-cols-[minmax(14rem,2fr)_8rem_9rem_7.5rem_11rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                    <span>Judul</span><span>Kategori</span><span>Penulis</span><span>Status</span><span>Aksi</span>
                </div>
                @forelse($articles as $article)
                    @php
                        $articleTranslations = $translationsByArticle->get($article->id, collect())->keyBy('locale');
                        $articlePayload = [
                            'id' => $article->id,
                            'title' => $article->title,
                            'body' => $article->body,
                            'image_caption' => $article->image_caption,
                            'keywords' => $article->keywords,
                            'channel_id' => $article->channel_id,
                            'author_id' => $article->author_id,
                            'image_url' => $article->image_url,
                            'status' => $article->status,
                            'is_featured' => (bool) $article->is_featured,
                            'is_editors_pick' => (bool) $article->is_editors_pick,
                            'is_opinion' => (bool) $article->is_opinion,
                            'show_in_lensa' => (bool) $article->show_in_lensa,
                            'translations' => collect(['en', 'zh'])->mapWithKeys(fn ($locale) => [
                                $locale => $articleTranslations->has($locale)
                                    ? [
                                        'title' => $articleTranslations->get($locale)->title,
                                        'body' => $articleTranslations->get($locale)->body,
                                        'is_ready' => (bool) $articleTranslations->get($locale)->is_ready,
                                    ]
                                    : ['title' => '', 'body' => '', 'is_ready' => false],
                            ])->all(),
                            'media' => $article->media->where('type', 'image')->map(fn ($media) => [
                                'id' => $media->id,
                                'url' => $media->url,
                                'type' => 'image',
                                'name' => $media->original_name,
                                'original_name' => $media->original_name,
                                'caption' => $media->caption,
                                'is_cover' => (bool) $media->is_cover,
                                'sort_order' => $media->sort_order,
                            ])->values()->all(),
                        ];
                    @endphp
                    <div
                        class="admin-row grid grid-cols-[minmax(14rem,2fr)_8rem_9rem_7.5rem_11rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0"
                        :class="isSelected({{ $article->id }}) && 'is-selected'"
                        tabindex="0"
                        role="button"
                        aria-label="Ubah artikel {{ $article->title }}"
                        @click="if (!$event.target.closest('a, button, form, input')) openEdit(@js($articlePayload))"
                        @keydown.enter.prevent="openEdit(@js($articlePayload))"
                    >
                        <span class="flex items-center gap-2">
                            <input class="bulk-checkbox" type="checkbox" :checked="isSelected({{ $article->id }})" @change="toggleSelected({{ $article->id }})" aria-label="Pilih {{ $article->title }}">
                            <strong class="row-title font-semibold text-ink">{{ $article->title }}</strong>
                        </span>
                        <span class="text-ink-soft">{{ $article->channel->name }}</span>
                        <span class="truncate text-ink-soft">{{ $article->author->name }}</span>
                        <span class="status-pill status-{{ $article->status }}">{{ ucfirst($article->status) }}</span>
                        <span class="flex gap-2">
                            <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click="openEdit(@js($articlePayload))">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                Ubah
                            </button>
                            @if($canDeleteArticles)
                                <button class="admin-btn admin-btn-sm admin-btn-soft-red" type="button" @click="deleteOpen = true; deleteAction = @js(route('admin.articles.destroy', $article)); deleteTitle = @js($article->title)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    Hapus
                                </button>
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada artikel.</p>
                @endforelse
            </div>
        </div>
        <div class="border-t border-line p-4">{{ $articles->links() }}</div>
    </section>
    </x-admin.bulk>

    {{-- Statistik artikel paling banyak dilihat --}}
    <section class="article-view-stats" aria-labelledby="article-view-stats-title">
        <div class="article-view-stats__head">
            <div>
                <p class="article-view-stats__kicker">STATISTIK KONTEN</p>
                <h2 id="article-view-stats-title">Artikel Paling Banyak Dilihat</h2>
                <p class="article-view-stats__sub">Peringkat berdasarkan total kunjungan artikel yang Anda kelola.</p>
            </div>
            <span class="article-view-stats__badge">TOP 5</span>
        </div>

        @if($topViewed->isNotEmpty())
            @php($maxViews = max(1, (int) $topViewed->max('views_total')))
            <ol class="article-view-stats__list">
                @foreach($topViewed as $index => $viewed)
                    <li>
                        <a class="article-view-stat" href="{{ route('admin.articles.index', ['edit' => $viewed->id]) }}">
                            <span class="article-view-stat__rank">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="article-view-stat__body">
                                <strong>{{ $viewed->title }}</strong>
                                <small>{{ $viewed->channel?->name }} &middot; {{ $viewed->author?->name }}</small>
                                <span class="article-view-stat__bar" aria-hidden="true">
                                    <span style="width: {{ max(4, (int) round(($viewed->views_total / $maxViews) * 100)) }}%"></span>
                                </span>
                            </span>
                            <span class="article-view-stat__count">
                                {{ number_format((int) $viewed->views_total, 0, ',', '.') }}
                                <small>dilihat</small>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="article-view-stats__empty">Belum ada data kunjungan. Statistik akan muncul setelah artikel dibaca pengunjung.</p>
        @endif
    </section>

    {{-- Modal artikel --}}
    <div class="modal-overlay" x-show="formOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="article-modal-title">
        <div class="modal-backdrop" @click="closeForm()"></div>
        <div
            class="modal-panel modal-panel-lg"
            x-show="formOpen"
            @click.stop
            x-transition:enter="modal-card-enter"
            x-transition:enter-start="modal-card-start"
            x-transition:enter-end="modal-card-end"
            x-transition:leave="modal-card-leave"
            x-transition:leave-start="modal-card-leave-start"
            x-transition:leave-end="modal-card-leave-end"
        >
            <div class="modal-head">
                <div>
                    <p class="modal-kicker" x-text="editing ? 'EDIT ARTIKEL' : 'ARTIKEL BARU'"></p>
                    <h2 id="article-modal-title" class="modal-title" x-text="editing ? 'Ubah Artikel' : 'Buat Artikel'"></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="closeForm()">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <form
                class="modal-scroll"
                method="POST"
                enctype="multipart/form-data"
                :action="formAction"
                x-ref="articleForm"
                @submit="syncEditor(); syncMediaInput()"
            >
                @csrf
                <input type="hidden" name="_method" x-bind:value="editing ? 'PUT' : 'POST'">

                <div class="form-guide">
                    <span class="form-guide-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M8 8h7M8 12h5"/></svg>
                    </span>
                    <div>
                        <strong>Panduan pengisian</strong>
                        <p>1 Identitas &rarr; 2 Isi &amp; terjemahan &rarr; 3 Foto &rarr; 4 Kata kunci &rarr; 5 Penempatan &rarr; 6 Status.</p>
                    </div>
                </div>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">01</b>
                        <div>
                            <p class="section-title">INFORMASI DASAR</p>
                            <p class="section-hint">Judul, kategori, dan penulis artikel. Kolom bertanda <i class="req">*</i> wajib diisi.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label class="field">
                            <span>Judul berita <i class="req">*</i></span>
                            <input class="input" name="title" x-model="form.title" required>
                        </label>
                        <div class="form-grid cols-2">
                            <div class="field dropdown" @click.outside="channelOpen = false">
                                <span>Kategori <i class="req">*</i></span>
                                <input type="hidden" name="channel_id" x-model="form.channel_id" required>
                                <button class="select-trigger" type="button" @click="channelOpen = !channelOpen; authorOpen = false; statusOpen = false" :aria-expanded="channelOpen">
                                    <span :class="!currentChannel() && 'placeholder'" x-text="currentChannel()?.name || 'Pilih kategori'"></span>
                                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="dropdown-menu" x-show="channelOpen" x-cloak>
                                    <p class="dropdown-label">PILIH KATEGORI</p>
                                    <template x-for="(channel, index) in channels" :key="channel.id">
                                        <div>
                                            <p
                                                class="dropdown-label channel-group-label"
                                                x-show="index === 0 || channels[index - 1].group !== channel.group"
                                                x-text="channel.group"
                                                x-cloak
                                            ></p>
                                            <div class="channel-option" :class="String(form.channel_id) === String(channel.id) && 'is-selected'">
                                                <button
                                                    class="dropdown-option channel-option-main"
                                                    type="button"
                                                    @click="form.channel_id = String(channel.id); channelOpen = false"
                                                >
                                                    <span class="flex-1">
                                                        <span class="block" x-text="channel.name"></span>
                                                        <small class="channel-option-placement" x-text="channel.placement"></small>
                                                    </span>
                                                    <svg x-show="String(form.channel_id) === String(channel.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                                </button>
                                                <span class="channel-lock" x-show="channel.is_default" title="Kategori default tidak dapat dihapus" aria-label="Kategori default">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                                </span>
                                                <button class="channel-delete" type="button" x-show="canManageChannels && !channel.is_default" title="Hapus kategori" aria-label="Hapus kategori" @click.stop="askDeleteChannel(channel)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                                </button>
                                            </div>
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
                                <p class="channel-placement-hint">Pilihan diurutkan sesuai susunan section di beranda.</p>
                            </div>

                            <div class="field dropdown" @click.outside="authorOpen = false">
                                <span>Penulis <i class="req">*</i></span>
                                <input type="hidden" name="author_id" :value="form.author_id" required>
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
                                        <button
                                            class="dropdown-option"
                                            type="button"
                                            :class="String(form.author_id) === String(author.id) && 'is-selected'"
                                            @click="form.author_id = String(author.id); authorOpen = false"
                                        >
                                            <span class="avatar">
                                                <img x-show="author.avatar_url" :src="author.avatar_url" alt="">
                                                <span x-show="!author.avatar_url" x-text="author.initials"></span>
                                            </span>
                                            <span class="flex-1" x-text="author.name"></span>
                                            <svg x-show="String(form.author_id) === String(author.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">02</b>
                        <div>
                            <p class="section-title">ISI ARTIKEL</p>
                            <p class="section-hint">Tulis berita dalam Bahasa Indonesia. Toolbar yang sama tersedia untuk terjemahan di bawah.</p>
                        </div>
                    </div>
                    <label class="field">
                        <span>Isi artikel <i class="req">*</i></span>
                        <textarea class="body-editor" name="body" x-ref="bodyEditor" required></textarea>
                    </label>
                    <div class="form-info-note">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <span><strong>Terjemahan opsional.</strong> Bahasa Indonesia adalah versi utama. Isi English/中文 jika tersedia, lalu aktifkan “Siap tayang” agar versi tersebut dipakai pembaca.</span>
                    </div>
                    @include('admin.articles.partials.translation-fields', ['translations' => collect(), 'alpine' => true])
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">03</b>
                        <div>
                            <p class="section-title">FOTO &amp; CAPTION</p>
                            <p class="section-hint">Tambahkan beberapa foto, lalu tentukan sampul dan keterangan tiap foto. Video dikelola terpisah di menu Video.</p>
                        </div>
                    </div>
                    <div class="form-guide">
                        <span class="form-guide-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 4v5"/></svg>
                        </span>
                        <div>
                            <strong>Ukuran foto untuk carousel artikel</strong>
                            <p>Gunakan <b>1600 &times; 900 px</b> dengan rasio <b>16:9</b> agar gambar tidak terpotong frame. Minimum <b>1280 &times; 720 px</b>, format JPG/WebP, ukuran file maksimal sekitar <b>500 KB</b>.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div
                            class="dropzone"
                            data-upload-manual
                            :class="dragActive && 'is-dragging'"
                            @dragover.prevent="dragActive = true"
                            @dragleave.prevent="dragActive = false"
                            @drop.prevent="fileDropped($event)"
                            @click="if (!$event.target.closest('button, label')) $refs.mediaInput.click()"
                        >
                            <input class="sr-only" id="article-media" x-ref="mediaInput" type="file" name="media[]" multiple accept="image/jpeg,image/png,image/webp" @change="fileSelected($event)">
                            <input class="sr-only" type="hidden" name="media_payload" x-ref="mediaPayload">
                            <input type="hidden" name="image_caption" :value="form.image_caption">
                            <span class="dropzone-media">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m4 17 5-5 3 3 3-4 5 6"/></svg>
                            </span>
                            <strong class="dropzone-title" x-text="mediaItems.some((item) => item.pending) ? 'Menyiapkan pratinjau foto...' : mediaItems.length ? `${mediaItems.length} foto siap disimpan` : 'Tambahkan foto'"></strong>
                            <small class="text-xs text-ink-soft">Drag &amp; drop beberapa foto atau pilih dari perangkat &middot; JPG, PNG, WebP &middot; maksimal 20 file &middot; disarankan 16:9</small>
                            <label class="admin-btn admin-btn-sm admin-btn-ghost" for="article-media">Pilih foto</label>
                        </div>

                        <div class="media-grid" x-show="mediaItems.length" x-cloak>
                            <template x-for="(item, index) in mediaItems" :key="item.key">
                                <div class="media-card-wrap">
                                    <div class="media-card" :class="item.is_cover && 'is-cover'">
                                        <div class="media-card-preview">
                                            <template x-if="!item.pending && item.url">
                                                <img :src="item.url" :alt="item.caption || item.name">
                                            </template>
                                            <span class="media-card-cover" x-show="item.is_cover && !item.pending">Sampul</span>
                                            <span class="media-card-loading" x-show="item.pending" x-cloak>Menyiapkan pratinjau...</span>
                                        </div>
                                        <div class="media-card-tools">
                                            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" title="Jadikan sampul" :disabled="item.is_cover" @click="setCover(item)">Sampul</button>
                                            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" title="Pindah ke kiri" :disabled="index === 0" @click="moveMedia(item, -1)">&larr;</button>
                                            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" title="Pindah ke kanan" :disabled="index === mediaItems.length - 1" @click="moveMedia(item, 1)">&rarr;</button>
                                        </div>
                                        <div class="media-card-caption">
                                            <input class="input" type="text" x-model="item.caption" @input="syncMediaInput()" placeholder="Keterangan foto..." :aria-label="`Keterangan ${item.name}`">
                                            <small class="block truncate pt-1 text-xs text-ink-soft" x-text="item.name"></small>
                                        </div>
                                    </div>
                                    <button class="media-card-remove" type="button" title="Hapus foto" aria-label="Hapus foto" @click="removeMedia(item)">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">04</b>
                        <div>
                            <p class="section-title">KATA KUNCI</p>
                            <p class="section-hint">Pilih kata kunci yang sudah ada atau tambahkan baru.</p>
                        </div>
                    </div>
                    <input type="hidden" name="keywords" :value="keywordInput()">
                    <div class="dropdown keyword-dropdown" x-ref="keywordDropdown" @click.outside="keywordOpen = false; keywordInfoOpen = false">
                        <button class="select-trigger" type="button" @click="toggleKeywordDropdown()" :aria-expanded="keywordOpen">
                            <span :class="selectedKeywords.length === 0 && 'placeholder'" x-text="selectedKeywords.length ? selectedKeywords.length + ' kata kunci dipilih' : 'Pilih kata kunci...'"></span>
                            <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="dropdown-menu" x-show="keywordOpen" x-cloak>
                            <button class="dropdown-add" type="button" x-show="canManageKeywords" @click="openKeywordModal()">
                                <span class="dropdown-add-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                </span>
                                <span class="dropdown-add-copy">
                                    <strong>Tambah kata kunci baru</strong>
                                    <small>Kata kunci baru langsung dipilih untuk artikel ini</small>
                                </span>
                                <span class="dropdown-add-arrow" aria-hidden="true">&#8594;</span>
                            </button>
                            <p class="dropdown-label">KATA KUNCI TERSEDIA</p>
                            <template x-for="tag in tags" :key="tag.id">
                                <div class="flex items-center gap-1">
                                    <button class="dropdown-option flex-1" type="button" :class="selectedKeywords.includes(tag.name) && 'is-selected'" @click="toggleKeyword(tag.name)">
                                        <span class="grid h-4 w-4 place-items-center rounded border" :class="selectedKeywords.includes(tag.name) ? 'border-accent bg-accent text-white' : 'border-line'">
                                            <svg x-show="selectedKeywords.includes(tag.name)" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                        </span>
                                        <span x-text="tag.name"></span>
                                    </button>
                                    <button class="tag-delete" type="button" x-show="canManageKeywords" title="Hapus dari daftar" @click.stop="askDeleteKeyword(tag)">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    </button>
                                </div>
                            </template>
                            <p class="dropdown-empty" x-show="tags.length === 0">Belum ada kata kunci. Tambahkan yang baru.</p>
                        </div>
                        <div class="keyword-selection" x-show="selectedKeywords.length" x-cloak>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="name in selectedKeywords" :key="name">
                                    <span class="chip">
                                        <span x-text="name"></span>
                                        <button type="button" @click="removeKeyword(name)" aria-label="Hapus kata kunci">
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                        </button>
                                    </span>
                                </template>
                            </div>
                            <button class="keyword-info-trigger" type="button" @click="toggleKeywordInfo()" :aria-expanded="keywordInfoOpen">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                Info penggunaan
                                <b x-text="selectedKeywords.length"></b>
                            </button>
                        </div>
                        <div class="keyword-info-panel" x-show="keywordInfoOpen && selectedKeywords.length" x-cloak>
                            <span class="keyword-info-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                            </span>
                            <div>
                                <strong>Kata kunci akan digunakan</strong>
                                <p x-text="`${selectedKeywords.length} kata kunci terpilih disimpan pada artikel dan dipakai saat pencarian serta pengelompokan konten.`"></p>
                            </div>
                            <button type="button" @click="keywordInfoOpen = false" aria-label="Tutup informasi">&times;</button>
                        </div>
                    </div>
                    <div class="keyword-dropdown-spacer" x-show="keywordOpen" x-cloak aria-hidden="true"></div>
                </section>

                @if($canManageEditorialFlags)
                    @include('admin.articles.partials.editorial-flags', ['article' => [], 'canManageEditorialFlags' => true, 'alpine' => true, 'badge' => '05'])
                @endif

                @if($canManageStatus)
                    <section class="form-section form-section-final">
                        <div class="section-heading">
                            <b class="section-badge">06</b>
                            <div>
                                <p class="section-title">STATUS ARTIKEL</p>
                                <p class="section-hint" x-text="statusHint()"></p>
                            </div>
                        </div>
                        <div class="field dropdown drop-up" @click.outside="statusOpen = false">
                            <span>Status saat disimpan <i class="req">*</i></span>
                            <input type="hidden" name="status" x-model="form.status" required>
                            <button class="select-trigger" type="button" @click="statusOpen = !statusOpen; channelOpen = false; authorOpen = false" :aria-expanded="statusOpen">
                                <span :class="!currentStatus() && 'placeholder'" x-text="currentStatus()?.label || 'Pilih status'"></span>
                                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="dropdown-menu" x-show="statusOpen" x-cloak>
                                <template x-for="status in statuses" :key="status.value">
                                    <button
                                        class="dropdown-option"
                                        type="button"
                                        :class="form.status === status.value && 'is-selected'"
                                        @click="form.status = status.value; statusOpen = false"
                                    >
                                        <span class="flex-1" x-text="status.label"></span>
                                        <svg x-show="form.status === status.value" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <p class="form-info-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                            <span>Status menentukan kapan artikel tampil di halaman publik. Periksa kembali sebelum menyimpan.</span>
                        </p>
                    </section>
                @endif

                <div class="modal-foot">
                    <span class="shortcut-hint">Simpan cepat <kbd>Ctrl</kbd> + <kbd>Enter</kbd></span>
                    <div class="flex gap-3">
                        <button class="admin-btn admin-btn-ghost" type="button" @click="closeForm()">Batal</button>
                        <button class="admin-btn admin-btn-dark" type="submit" x-text="submitLabel()">Simpan Draf</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal hapus artikel --}}
    <div class="modal-overlay" x-show="deleteOpen" x-cloak role="dialog" aria-modal="true">
        <div class="modal-backdrop" @click="deleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="deleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="deleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 class="mt-4 font-serif text-2xl font-bold text-ink">Pindahkan ke sampah?</h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="deleteTitle"></p>
            <form class="mt-6 flex justify-center gap-3" method="POST" :action="deleteAction">
                @csrf
                @method('DELETE')
                <button class="admin-btn admin-btn-ghost" type="button" @click="deleteOpen = false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit">Hapus</button>
            </form>
        </div>
    </div>

    {{-- Modal konfirmasi hapus kategori / kata kunci --}}
    <div class="modal-overlay modal-overlay--top" x-show="confirmDeleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="list-delete-title">
        <div class="modal-backdrop" @click="cancelDeleteList()"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="confirmDeleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="cancelDeleteList()">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="list-delete-title" class="mt-4 font-serif text-2xl font-bold text-ink" x-text="pendingDelete?.type === 'keyword' ? 'Hapus kata kunci?' : 'Hapus kategori?'"></h2>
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

    {{-- Modal tambah kata kunci --}}
    <div class="modal-overlay modal-overlay--top" x-show="keywordModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="keyword-modal-title">
        <div class="modal-backdrop" @click="keywordModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="keywordModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">KATA KUNCI</p>
                    <h2 id="keyword-modal-title" class="modal-title">Tambah Kata Kunci</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="keywordModalOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-3 p-6">
                <label class="field">
                    <span>Nama kata kunci <i class="req">*</i></span>
                    <input class="input" x-ref="newKeyword" x-model="keywordName" @keydown.enter.prevent="addKeyword()" placeholder="Masukkan kata kunci baru...">
                </label>
                <p class="form-error" x-show="keywordError" x-text="keywordError" x-cloak></p>
            </div>
            <div class="flex justify-end gap-3 border-t border-line px-6 py-4">
                <button class="admin-btn admin-btn-ghost" type="button" @click="keywordModalOpen = false">Batal</button>
                <button class="admin-btn admin-btn-dark" type="button" @click="addKeyword()" :disabled="keywordSaving || !keywordName.trim()">Simpan</button>
            </div>
        </div>
    </div>

    {{-- Modal tambah kategori --}}
    <div class="modal-overlay modal-overlay--top" x-show="channelModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="channel-modal-title">
        <div class="modal-backdrop" @click="channelModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="channelModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">KATEGORI</p>
                    <h2 id="channel-modal-title" class="modal-title">Tambah Kategori</h2>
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

    {{-- Modal tautan Summernote --}}
    <div class="modal-overlay modal-overlay--top" x-show="linkModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="sn-link-title">
        <div class="modal-backdrop" @click="linkModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="linkModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">SUMMERNOTE</p>
                    <h2 id="sn-link-title" class="modal-title">Sisipkan Tautan</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="linkModalOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-4 p-6">
                <label class="field">
                    <span>Teks tautan</span>
                    <input class="input" x-ref="linkText" x-model="linkForm.text" @keydown.enter.prevent="saveLink()" placeholder="Nama yang tampil">
                </label>
                <label class="field">
                    <span>URL <i class="req">*</i></span>
                    <input class="input" type="url" x-model="linkForm.url" @keydown.enter.prevent="saveLink()" placeholder="https://contoh.id">
                </label>
                <p class="section-hint">Tautan dibuka pada tab baru.</p>
            </div>
            <div class="flex justify-end gap-3 border-t border-line px-6 py-4">
                <button class="admin-btn admin-btn-ghost" type="button" @click="linkModalOpen = false">Batal</button>
                <button class="admin-btn admin-btn-dark" type="button" @click="saveLink()">Sisipkan</button>
            </div>
        </div>
    </div>

    {{-- Modal gambar Summernote --}}
    <div class="modal-overlay modal-overlay--top" x-show="imageModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="sn-image-title">
        <div class="modal-backdrop" @click="imageModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="imageModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">SUMMERNOTE</p>
                    <h2 id="sn-image-title" class="modal-title">Sisipkan Gambar</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="imageModalOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-4 p-6">
                <div class="form-guide">
                    <span class="form-guide-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 4v5"/></svg>
                    </span>
                    <div>
                        <strong>Ukuran gambar disarankan</strong>
                        <p>1600 &times; 900 px &middot; rasio 16:9 &middot; minimum 1280 &times; 720 px &middot; JPG/WebP &middot; maksimal ~500 KB. Pratinjau muncul setelah unggah selesai.</p>
                    </div>
                </div>
                <label
                    class="dropzone image-dropzone"
                    data-upload-manual
                    :class="imageDragActive && 'is-dragging'"
                    @dragover.prevent="imageDragActive = true"
                    @dragenter.prevent="imageDragActive = true"
                    @dragleave.prevent="imageDragActive = false"
                    @drop.prevent="imageDropped($event)"
                >
                    <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp,image/gif" x-ref="imageFile" @change="imageSelected($event)">
                    <span class="dropzone-media">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 15v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3"/></svg>
                    </span>
                    <span class="dropzone-title" x-text="imageUploading ? 'Mengunggah gambar...' : 'Tarik gambar ke sini atau klik untuk memilih'"></span>
                    <span class="dropzone-hint">JPG, PNG, WebP, atau GIF &middot; maksimal 5 MB &middot; disarankan 16:9</span>
                    <span class="image-upload-name" x-show="imageUploadName && !imageUploading" x-text="imageUploadName" x-cloak></span>
                </label>
                <template x-if="imageForm.url && !imageUploading">
                    <div class="image-upload-preview">
                        <img :src="imageForm.url" alt="Pratinjau gambar">
                    </div>
                </template>
                <p class="form-error" x-show="imageUploadError" x-text="imageUploadError" x-cloak></p>
                <label class="field">
                    <span>URL gambar <i class="req">*</i></span>
                    <input class="input" type="url" x-ref="imageUrl" x-model="imageForm.url" @keydown.enter.prevent="saveImage()" placeholder="https://contoh.id/gambar.jpg">
                </label>
                <label class="field">
                    <span>Teks alternatif</span>
                    <input class="input" x-model="imageForm.alt" @keydown.enter.prevent="saveImage()" placeholder="Deskripsi singkat gambar">
                </label>
            </div>
            <div class="flex justify-end gap-3 border-t border-line px-6 py-4">
                <button class="admin-btn admin-btn-ghost" type="button" @click="imageModalOpen = false">Batal</button>
                <button class="admin-btn admin-btn-dark" type="button" @click="saveImage()">Sisipkan</button>
            </div>
        </div>
    </div>
</div>
@endsection
