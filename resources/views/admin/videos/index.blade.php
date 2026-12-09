@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="videoManager({
        storeAction: @js(route('admin.videos.store')),
        baseAction: @js(url('/admin/video')),
        categoryAction: @js(route('admin.video-categories.store')),
        categoryBaseAction: @js(url('/admin/video/kategori')),
        categories: @js($categories->map(fn ($category) => ['id' => (string) $category->id, 'name' => $category->name, 'is_default' => (bool) $category->is_default])->values()),
        firstCategory: @js((string) ($categories->firstWhere('is_default', true)?->id ?? $categories->first()?->id)),
        videos: @js($videoPayload),
        filterCategory: @js((string) $filterCategory),
        filterActive: @js((string) $filterActive),
        initialOpen: @js(request()->has('create') ? 'create' : (request()->filled('edit') ? 'edit' : '')),
        initialEdit: @js($initialEdit),
    })"
    @keydown.escape.window="handleEscape()"
    @keydown.ctrl.enter.window.prevent="submitForm()"
    @keydown.meta.enter.window.prevent="submitForm()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">STUDIO VIDEO</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Video</h1>
            <p class="mt-1 text-sm text-ink-soft">Kelola arsip video YouTube, kategori, dan tampilannya di halaman publik.</p>
        </div>
        <button class="admin-btn admin-btn-dark" type="button" @click="openCreate()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Video
        </button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card"><p class="text-xs font-bold uppercase tracking-wide text-ink-soft">Total video</p><p class="mt-2 font-serif text-3xl font-bold text-ink">{{ $stats['total'] }}</p></div>
        <div class="stat-card"><p class="text-xs font-bold uppercase tracking-wide text-ink-soft">Aktif</p><p class="mt-2 font-serif text-3xl font-bold text-ink">{{ $stats['active'] }}</p></div>
        <div class="stat-card"><p class="text-xs font-bold uppercase tracking-wide text-ink-soft">Nonaktif</p><p class="mt-2 font-serif text-3xl font-bold text-ink">{{ $stats['inactive'] }}</p></div>
        <div class="stat-card"><p class="text-xs font-bold uppercase tracking-wide text-ink-soft">Kategori</p><p class="mt-2 font-serif text-3xl font-bold text-ink">{{ $stats['categories'] }}</p></div>
    </div>

    <form class="admin-filter-bar" method="GET" action="{{ route('admin.videos.index') }}" x-ref="filterForm">
        <x-admin.search :value="$q" placeholder="Cari judul atau deskripsi video..." label="Cari video" class="admin-search-article" />
        <x-admin.filter-select
            name="category"
            model="filterCategory"
            open="filterCategoryOpen"
            kind="category"
            label="Filter kategori"
            all-label="Semua kategori"
            width="lg:w-52"
            :options="$categories->map(fn ($category) => ['value' => (string) $category->id, 'label' => $category->name])->values()->all()"
        />
        <x-admin.filter-select
            name="active"
            model="filterActive"
            open="filterActiveOpen"
            kind="active"
            label="Filter status"
            all-label="Semua status"
            width="lg:w-44 admin-filter-status"
            :options="[['value' => '1', 'label' => 'Aktif'], ['value' => '0', 'label' => 'Nonaktif']]"
        />
    </form>

    <x-admin.bulk
        :action="route('admin.videos.bulkDestroy')"
        :clear-action="route('admin.videos.clear')"
        :ids="$ids"
        :label="'video'"
        :total="$total"
    >
        <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-paper-alt text-xs uppercase tracking-wide text-ink-soft">
                        <tr>
                            <th class="w-12 px-4 py-3"><span class="sr-only">Pilih</span></th>
                            <th class="px-4 py-3">Video</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Sumber</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($videos as $video)
                            <tr
                                class="admin-row border-t border-line align-middle"
                                :class="isSelected({{ $video->id }}) && 'is-selected'"
                                tabindex="0"
                                role="button"
                                aria-label="Ubah video {{ $video->title }}"
                                @click="if (!$event.target.closest('a, button, form, input, label')) openEdit(@js($videoPayload[$loop->index]))"
                                @keydown.enter.prevent="openEdit(@js($videoPayload[$loop->index]))"
                            >
                                <td class="px-4 py-3">
                                    <input class="bulk-checkbox" type="checkbox" :checked="isSelected({{ $video->id }})" @change="toggleSelected({{ $video->id }})" aria-label="Pilih video {{ $video->title }}">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img class="h-11 w-20 flex-none rounded-lg border border-line object-cover" src="{{ $video->poster_url }}" alt="" loading="lazy">
                                        <div>
                                            <strong class="row-title block font-semibold text-ink">{{ $video->title }}</strong>
                                            <small class="text-[11px] text-ink-soft">/video/{{ $video->slug }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink-soft">{{ $video->category?->name ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="admin-badge">YouTube</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="status-pill {{ $video->is_active ? 'is-on' : 'is-off' }}"><i></i>{{ $video->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-nowrap items-center gap-2 whitespace-nowrap">
                                        <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click="openEdit(@js($videoPayload[$loop->index]))">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                            Ubah
                                        </button>
                                        <button class="admin-btn admin-btn-sm admin-btn-soft-red" type="button" @click="deleteAction = @js(route('admin.videos.destroy', $video)); deleteTitle = @js($video->title); deleteOpen = true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="admin-empty" colspan="6">Belum ada video. Tambahkan video pertama untuk mulai mengisi daftar ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line p-4">{{ $videos->links() }}</div>
        </section>
    </x-admin.bulk>

    {{-- Modal video --}}
    <div class="modal-overlay" x-show="formOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="video-modal-title">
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
                    <p class="modal-kicker" x-text="editing ? 'EDIT VIDEO' : 'VIDEO BARU'"></p>
                    <h2 id="video-modal-title" class="modal-title" x-text="editing ? 'Ubah Video' : 'Tambah Video'"></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="closeForm()">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <form
                class="modal-scroll"
                method="POST"
                :action="formAction"
                x-ref="videoForm"
                @submit="syncEditor()"
                data-loading-label="Menyimpan video..."
            >
                @csrf
                <input type="hidden" name="_method" x-bind:value="editing ? 'PUT' : 'POST'">

                <div class="form-guide">
                    <span class="form-guide-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M8 8h7M8 12h5"/></svg>
                    </span>
                    <div>
                        <strong>Panduan pengisian</strong>
                        <p>Temukan ID video dari tautan YouTube. Pratinjau otomatis muncul sebelum disimpan.</p>
                    </div>
                </div>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">01</b>
                        <div>
                            <p class="section-title">INFORMASI VIDEO</p>
                            <p class="section-hint">Judul, kategori, dan tautan YouTube. Kolom bertanda <i class="req">*</i> wajib diisi.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label class="field">
                            <span>Judul video <i class="req">*</i></span>
                            <input class="input" type="text" name="title" x-model="form.title" maxlength="180" placeholder="Judul video" required>
                        </label>
                        <div class="field dropdown" @click.outside="categoryOpen = false">
                            <span>Kategori <i class="req">*</i></span>
                            <input type="hidden" name="video_category_id" x-model="form.video_category_id" required>
                            <button class="select-trigger" type="button" @click="categoryOpen = !categoryOpen" :aria-expanded="categoryOpen">
                                <span :class="!currentCategory() && 'placeholder'" x-text="currentCategory()?.name || 'Pilih kategori'"></span>
                                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="dropdown-menu" x-show="categoryOpen" x-cloak>
                                <p class="dropdown-label">PILIH KATEGORI</p>
                                <template x-for="category in categories" :key="category.id">
                                    <div class="channel-option" :class="String(form.video_category_id) === String(category.id) && 'is-selected'">
                                        <button class="dropdown-option channel-option-main" type="button" @click="chooseCategory(category.id)">
                                            <span class="flex-1" x-text="category.name"></span>
                                            <svg x-show="String(form.video_category_id) === String(category.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                        </button>
                                        <span class="channel-lock" x-show="category.is_default" title="Kategori default tidak dapat dihapus" aria-label="Kategori default">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                        </span>
                                        <button class="channel-delete" type="button" x-show="!category.is_default" title="Hapus kategori" aria-label="Hapus kategori" @click.stop="askDeleteCategory(category)">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                        </button>
                                    </div>
                                </template>
                                <div class="dropdown-manage">
                                    <div class="dropdown-manage-copy">
                                        <strong>Kategori video</strong>
                                        <small>Kategori baru langsung dipilih untuk video ini.</small>
                                    </div>
                                    <button class="dropdown-manage-add" type="button" @click="openCategoryModal()">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                        Tambah
                                    </button>
                                </div>
                            </div>
                        </div>
                        <label class="field sm:col-span-2">
                            <span>Link atau ID YouTube <i class="req">*</i></span>
                            <input class="input" type="text" name="youtube_url" x-model="form.youtube" @input="stopPreview()" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." required>
                            <small class="text-xs font-normal text-ink-soft">Mendukung watch, youtu.be, embed, shorts, live, atau ID 11 karakter.</small>
                            <span class="form-error" x-show="form.youtube && !youtubeId" x-cloak>Link belum dikenali. Periksa kembali tautan atau ID video.</span>
                        </label>
                    </div>

                    <div class="mt-4 overflow-hidden rounded-xl border border-line bg-ink">
                        <template x-if="youtubePreview">
                            <div class="relative">
                                <template x-if="!previewPlaying">
                                    <button type="button" class="group relative block w-full" @click="startPreview()" aria-label="Putar pratinjau video YouTube">
                                        <img class="aspect-video w-full object-cover opacity-90 transition group-hover:opacity-100" :src="youtubeThumb" alt="" loading="lazy">
                                        <span class="absolute inset-0 grid place-items-center bg-black/25">
                                            <span class="grid h-14 w-14 place-items-center rounded-full bg-white/95 text-ink shadow-lg transition group-hover:scale-105">
                                                <svg class="ml-0.5 h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 5 11 7-11 7V5Z"/></svg>
                                            </span>
                                        </span>
                                        <span class="absolute bottom-3 left-3 rounded-full bg-black/60 px-3 py-1 text-[11px] font-semibold tracking-wide text-white">YouTube · <span x-text="youtubeId"></span></span>
                                    </button>
                                </template>
                                <template x-if="previewPlaying">
                                    <iframe class="aspect-video w-full" :src="youtubePreview" title="Pratinjau video YouTube" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </template>
                            </div>
                        </template>
                        <div class="grid aspect-video place-items-center gap-2 text-center text-paper/60" x-show="!youtubePreview">
                            <svg class="mx-auto h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3V9Z"/></svg>
                            <p class="text-xs">Pratinjau video muncul otomatis setelah tautan valid.</p>
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs" x-show="youtubePreview" x-cloak>
                        <a class="font-semibold text-accent underline-offset-2 hover:underline" :href="youtubeWatchUrl" target="_blank" rel="noopener noreferrer">Buka di YouTube</a>
                        <button type="button" class="text-ink-soft hover:text-ink" x-show="previewPlaying" @click="stopPreview()">Tutup pratinjau</button>
                        <span class="text-ink-soft">Jika pratinjau tidak dapat diputar di sini, gunakan tautan YouTube.</span>
                    </div>

                    <div class="form-grid cols-2 mt-4">
                        <label class="field">
                            <span>Urutan tampil</span>
                            <input class="input" type="number" name="sort_order" x-model="form.sort_order" min="0" max="65535">
                        </label>
                        <label class="field">
                            <span>Tanggal terbit</span>
                            <input class="input" type="datetime-local" name="published_at" x-model="form.published_at">
                        </label>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">02</b>
                        <div>
                            <p class="section-title">DESKRIPSI &amp; TERJEMAHAN</p>
                            <p class="section-hint">Ringkasan yang tampil bersama video. Bahasa Indonesia adalah versi utama.</p>
                        </div>
                    </div>
                    <label class="field">
                        <span>Deskripsi video</span>
                        <textarea class="body-editor" name="description" x-ref="descriptionEditor" x-model="form.description" maxlength="2000"></textarea>
                    </label>
                    <div class="translation-fields translation-fields-compact">
                        <div class="translation-intro">
                            <strong>Terjemahan deskripsi</strong>
                            <p>Isi kolom di bawah jika tersedia; kosongkan untuk memakai deskripsi Bahasa Indonesia.</p>
                        </div>
                        @foreach(['en' => 'English', 'zh' => '中文'] as $locale => $label)
                            <details
                                class="translation-group"
                                :open="form.translations.{{ $locale }}.is_ready"
                                @toggle="if ($event.target.open) initTranslationEditor('{{ $locale }}')"
                            >
                                <summary>
                                    <span>
                                        <strong>{{ $label }}</strong>
                                        <small x-text="form.translations.{{ $locale }}.is_ready ? 'Siap tayang' : 'Belum diterjemahkan'"></small>
                                    </span>
                                </summary>
                                <div class="translation-body">
                                    <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" @click="copyTranslation('{{ $locale }}')">Salin dari Bahasa Indonesia</button>
                                    <label class="field">
                                        <span>Deskripsi ({{ $label }})</span>
                                        <textarea
                                            class="translation-editor"
                                            name="translations[{{ $locale }}][description]"
                                            x-ref="translationDescription{{ strtoupper($locale) }}"
                                            x-model="form.translations.{{ $locale }}.description"
                                            maxlength="2000"
                                        ></textarea>
                                    </label>
                                    <label class="translation-ready">
                                        <input type="hidden" name="translations[{{ $locale }}][is_ready]" value="0">
                                        <input type="checkbox" name="translations[{{ $locale }}][is_ready]" value="1" x-model="form.translations.{{ $locale }}.is_ready">
                                        Siap tayang
                                    </label>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>

                <section class="form-section form-section-final">
                    <div class="section-heading">
                        <b class="section-badge">03</b>
                        <div>
                            <p class="section-title">STATUS TAMPIL</p>
                            <p class="section-hint">Thumbnail diambil otomatis dari tautan YouTube. Atur status tayang video di sini.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <span>Status video</span>
                            <label class="account-toggle" :class="form.is_active ? 'is-on' : 'is-off'">
                                <input class="sr-only" type="checkbox" name="is_active" value="1" x-model="form.is_active">
                                <span class="account-toggle-track"><span class="account-toggle-knob"></span></span>
                                <span class="account-toggle-copy">
                                    <strong x-text="form.is_active ? 'Video Aktif' : 'Video Nonaktif'"></strong>
                                    <small x-text="form.is_active ? 'Video tampil di halaman publik.' : 'Video disimpan tetapi tidak ditampilkan.'"></small>
                                </span>
                            </label>
                        </div>
                    </div>
                </section>

                <div class="modal-foot">
                    <span class="shortcut-hint">Simpan cepat <kbd>Ctrl</kbd> + <kbd>Enter</kbd></span>
                    <div class="flex gap-3">
                        <button class="admin-btn admin-btn-ghost" type="button" @click="closeForm()">Batal</button>
                        <button class="admin-btn admin-btn-dark" type="submit" x-text="submitLabel"></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal kategori video --}}
    <div class="modal-overlay modal-overlay--top" x-show="categoryModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="video-category-modal-title">
        <div class="modal-backdrop" @click="categoryModalOpen = false"></div>
        <div class="modal-panel max-w-md" x-show="categoryModalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">KATEGORI VIDEO</p>
                    <h2 id="video-category-modal-title" class="modal-title">Tambah Kategori</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="categoryModalOpen = false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-3 p-6">
                <label class="field">
                    <span>Nama kategori <i class="req">*</i></span>
                    <input class="input" type="text" x-ref="newCategory" x-model="categoryName" @keydown.enter.prevent="addCategory()" placeholder="Contoh: Budaya" maxlength="80" required>
                </label>
                <p class="section-hint">Kategori baru langsung dipilih untuk video ini.</p>
                <p class="form-error" x-show="categoryError" x-text="categoryError" x-cloak></p>
            </div>
            <div class="flex justify-end gap-3 border-t border-line px-6 py-4">
                <button class="admin-btn admin-btn-ghost" type="button" @click="categoryModalOpen = false">Batal</button>
                <button class="admin-btn admin-btn-dark" type="button" @click="addCategory()" :disabled="categorySaving || !categoryName.trim()">Simpan</button>
            </div>
        </div>
    </div>

    {{-- Modal konfirmasi hapus kategori video --}}
    <div class="modal-overlay modal-overlay--top" x-show="categoryDeleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="video-category-delete-title">
        <div class="modal-backdrop" @click="categoryDeleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="categoryDeleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="categoryDeleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="video-category-delete-title" class="mt-4 font-serif text-2xl font-bold text-ink">Hapus kategori ini?</h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="categoryDeleteName"></p>
            <p class="section-hint mt-2">Video di kategori ini dipindahkan ke kategori default.</p>
            <p class="form-error" x-show="categoryDeleteError" x-text="categoryDeleteError" x-cloak></p>
            <div class="mt-6 flex justify-center gap-3">
                <button class="admin-btn admin-btn-ghost" type="button" @click="categoryDeleteOpen = false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="button" @click="deleteCategory()" :disabled="categoryDeleting">Hapus</button>
            </div>
        </div>
    </div>

    {{-- Modal hapus video --}}
    <div class="modal-overlay" x-show="deleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="video-delete-title">
        <div class="modal-backdrop" @click="deleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="deleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="deleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="video-delete-title" class="mt-4 font-serif text-2xl font-bold text-ink">Pindahkan video ke sampah?</h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="deleteTitle"></p>
            <form class="mt-6 flex justify-center gap-3" method="POST" :action="deleteAction" data-loading-label="Menghapus...">
                @csrf
                <input type="hidden" name="_method" value="DELETE">
                <button class="admin-btn admin-btn-ghost" type="button" @click="deleteOpen = false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit">Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection
