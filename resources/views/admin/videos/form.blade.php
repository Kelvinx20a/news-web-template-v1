@extends('layouts.admin')

@section('content')
@php
    $ready = fn (string $locale): bool => filter_var(
        old("translations.$locale.is_ready", (bool) ($translations[$locale]->is_ready ?? false)),
        FILTER_VALIDATE_BOOL
    );
@endphp
<div
    class="mx-auto max-w-4xl space-y-6 p-6 lg:p-8"
    x-data="{
        categoryId: @js((string) old('video_category_id', $video->video_category_id ?: (string) $categories->firstWhere('is_default', true)?->id)),
        isActive: @js((bool) old('is_active', $video->exists ? $video->is_active : true)),
        categories: @js($categories->map(fn ($category) => ['id' => (string) $category->id, 'name' => $category->name, 'is_default' => (bool) $category->is_default])->values()),
        categoryAction: @js(route('admin.video-categories.store')),
        categoryBaseAction: @js(url('/admin/video/kategori')),
        categoryOpen: false,
        categoryModalOpen: false,
        categoryName: '',
        categoryError: '',
        categorySaving: false,
        categoryDeleteOpen: false,
        categoryDeleteName: '',
        categoryDeleteError: '',
        categoryDeleting: false,
        pendingDeleteCategory: null,
        currentCategory() {
            return this.categories.find((category) => String(category.id) === String(this.categoryId)) || null;
        },
        chooseCategory(id) {
            this.categoryId = String(id);
            this.categoryOpen = false;
        },
        openCategoryModal() {
            this.categoryOpen = false;
            this.categoryName = '';
            this.categoryError = '';
            this.categoryModalOpen = true;
            this.$nextTick(() => this.$refs.newCategory?.focus());
        },
        async addCategory() {
            const name = (this.categoryName || '').trim();
            if (!name || this.categorySaving) return;
            this.categorySaving = true;
            this.categoryError = '';
            try {
                const response = await fetch(this.categoryAction, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    body: JSON.stringify({ name, is_active: true, sort_order: 0 }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.categoryError = payload.errors?.name?.[0] || payload.message || 'Kategori gagal disimpan.';
                    return;
                }
                this.categories = [...this.categories, {
                    id: String(payload.id), name: payload.name, is_default: !!payload.is_default,
                }];
                this.categoryId = String(payload.id);
                this.categoryName = '';
                this.categoryModalOpen = false;
                window.adminNotify?.({
                    type: 'created',
                    area: 'Video',
                    title: 'Kategori ditambahkan',
                    message: 'Kategori ' + payload.name + ' langsung dipilih untuk video ini.',
                });
            } catch (error) {
                this.categoryError = 'Tidak dapat menghubungi server.';
            } finally {
                this.categorySaving = false;
            }
        },
        askDeleteCategory(category) {
            if (category.is_default) return;
            this.pendingDeleteCategory = category;
            this.categoryDeleteName = `Kategori "${category.name}" akan dihapus.`;
            this.categoryDeleteError = '';
            this.categoryDeleteOpen = true;
        },
        async deleteCategory() {
            const category = this.pendingDeleteCategory;
            if (!category || this.categoryDeleting) return;
            this.categoryDeleting = true;
            this.categoryDeleteError = '';
            try {
                const response = await fetch(`${this.categoryBaseAction}/${category.id}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.categoryDeleteError = payload.message || 'Kategori gagal dihapus.';
                    return;
                }
                this.categories = this.categories.filter((item) => String(item.id) !== String(category.id));
                if (String(this.categoryId) === String(category.id)) {
                    this.categoryId = String(payload.fallback_id || this.categories[0]?.id || '');
                }
                this.categoryDeleteOpen = false;
                this.pendingDeleteCategory = null;
                window.adminNotify?.({
                    type: 'deleted',
                    area: 'Video',
                    title: 'Kategori dihapus',
                    message: 'Video terkait dipindahkan ke kategori default.',
                });
            } catch (error) {
                this.categoryDeleteError = 'Tidak dapat menghubungi server.';
            } finally {
                this.categoryDeleting = false;
            }
        },
        copyTranslation(locale, event) {
            const form = event.target.closest('form');
            const source = form?.querySelector('[name="description"]');
            const target = form?.querySelector(`[name="translations[${locale}][description]"]`);
            window.setKronikaTranslation(target, source?.value || '');
        },
        handleEscape() {
            if (this.categoryDeleteOpen) return void (this.categoryDeleteOpen = false);
            if (this.categoryModalOpen) return void (this.categoryModalOpen = false);
            this.categoryOpen = false;
        },
    }"
    @keydown.escape.window="handleEscape()"
    @admin:close-dropdowns.window="categoryOpen = false"
>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">STUDIO VIDEO</p>
        <h1 class="mt-2 font-serif text-4xl font-bold text-ink">{{ $video->exists ? 'Ubah Video' : 'Video Baru' }}</h1>
        <p class="mt-1 text-sm text-ink-soft">Video disimpan sebagai tautan YouTube. Thumbnail diambil otomatis dari YouTube.</p>
    </div>

    <form
        class="grid gap-5 rounded-2xl border border-line bg-paper p-6 shadow-sm"
        method="POST"
        action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}"
        data-loading-label="{{ $video->exists ? 'Menyimpan perubahan...' : 'Menyimpan video...' }}"
    >
        @csrf
        @if($video->exists) @method('PUT') @endif
        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <section class="form-section">
            <div class="section-heading">
                <b class="section-badge">01</b>
                <div>
                    <p class="section-title">INFORMASI VIDEO</p>
                    <p class="section-hint">Judul, kategori, tautan YouTube, dan penempatan.</p>
                </div>
            </div>
            <div class="form-grid">
                <label class="field">
                    <span>Judul video <i class="req">*</i></span>
                    <input class="input" name="title" value="{{ old('title', $video->title) }}" maxlength="180" required>
                </label>
                <div class="field dropdown" @click.outside="categoryOpen = false">
                    <span>Kategori <i class="req">*</i></span>
                    <input type="hidden" name="video_category_id" x-model="categoryId" required>
                    <button class="select-trigger" type="button" @click="categoryOpen = !categoryOpen" :aria-expanded="categoryOpen">
                        <span :class="!currentCategory() && 'placeholder'" x-text="currentCategory()?.name || 'Pilih kategori'"></span>
                        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="dropdown-menu" x-show="categoryOpen" x-cloak>
                        <p class="dropdown-label">PILIH KATEGORI</p>
                        <template x-for="category in categories" :key="category.id">
                            <div class="channel-option" :class="String(categoryId) === String(category.id) && 'is-selected'">
                                <button class="dropdown-option channel-option-main" type="button" @click="chooseCategory(category.id)">
                                    <span class="flex-1" x-text="category.name"></span>
                                    <svg x-show="String(categoryId) === String(category.id)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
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
                    <input class="input" name="youtube_url" value="{{ old('youtube_url', $video->youtube_url) }}" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." required>
                    <small class="text-xs font-normal text-ink-soft">Mendukung watch, youtu.be, embed, shorts, atau ID 11 karakter.</small>
                </label>
            </div>
            <div class="form-grid cols-2 mt-4">
                <label class="field">
                    <span>Urutan tampil</span>
                    <input class="input" type="number" name="sort_order" value="{{ old('sort_order', $video->sort_order ?: 0) }}" min="0" max="65535">
                </label>
                <label class="field">
                    <span>Tanggal terbit</span>
                    <input class="input" type="datetime-local" name="published_at" value="{{ old('published_at', $video->published_at?->format('Y-m-d\TH:i')) }}">
                </label>
            </div>
        </section>

        <section class="form-section">
            <div class="section-heading">
                <b class="section-badge">02</b>
                <div>
                    <p class="section-title">DESKRIPSI &amp; TERJEMAHAN</p>
                    <p class="section-hint">Bahasa Indonesia adalah versi utama. Isi terjemahan jika tersedia.</p>
                </div>
            </div>
            <label class="field">
                <span>Deskripsi video</span>
                <textarea class="input" name="description" rows="6" maxlength="2000" placeholder="Tulis deskripsi video...">{{ old('description', $video->description) }}</textarea>
            </label>
            <div class="translation-fields translation-fields-compact">
                <div class="translation-intro">
                    <strong>Terjemahan deskripsi</strong>
                    <p>Kosongkan untuk memakai deskripsi Bahasa Indonesia. Centang "Siap tayang" agar versi terjemahan ditampilkan.</p>
                </div>
                @foreach(['en' => 'English', 'zh' => '中文'] as $locale => $label)
                    <details class="translation-group" @if($ready($locale)) open @endif>
                        <summary>
                            <span>
                                <strong>{{ $label }}</strong>
                                <small>{{ $ready($locale) ? 'Siap tayang' : 'Belum diterjemahkan' }}</small>
                            </span>
                        </summary>
                        <div class="translation-body">
                            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" @click="copyTranslation('{{ $locale }}', $event)">Salin dari Bahasa Indonesia</button>
                            <label class="field">
                                <span>Deskripsi ({{ $label }})</span>
                                <textarea class="input" name="translations[{{ $locale }}][description]" rows="5" maxlength="2000" placeholder="Deskripsi versi {{ $label }}">{{ old("translations.$locale.description", $translations[$locale]->description ?? '') }}</textarea>
                            </label>
                            <label class="translation-ready">
                                <input type="hidden" name="translations[{{ $locale }}][is_ready]" value="0">
                                <input type="checkbox" name="translations[{{ $locale }}][is_ready]" value="1" @checked($ready($locale))>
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
                    <p class="section-hint">Atur status tayang video di sini.</p>
                </div>
            </div>
            <div class="field">
                <span>Status video</span>
                <label class="account-toggle" :class="isActive ? 'is-on' : 'is-off'">
                    <input class="sr-only" type="checkbox" name="is_active" value="1" x-model="isActive">
                    <span class="account-toggle-track"><span class="account-toggle-knob"></span></span>
                    <span class="account-toggle-copy">
                        <strong x-text="isActive ? 'Video Aktif' : 'Video Nonaktif'"></strong>
                        <small x-text="isActive ? 'Video tampil di halaman publik.' : 'Video disimpan tetapi tidak ditampilkan.'"></small>
                    </span>
                </label>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-5">
            <a class="admin-btn admin-btn-ghost" href="{{ route('admin.videos.index') }}">Batal</a>
            <button class="admin-btn admin-btn-dark" type="submit">{{ $video->exists ? 'Simpan Perubahan' : 'Simpan Video' }}</button>
        </div>
    </form>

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
                    <input class="input" x-ref="newCategory" x-model="categoryName" @keydown.enter.prevent="addCategory()" placeholder="Contoh: Budaya" maxlength="80" required>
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

    <div class="modal-overlay modal-overlay--top" x-show="categoryDeleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="video-category-delete-title">
        <div class="modal-backdrop" @click="categoryDeleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="categoryDeleteOpen" @click.stop>
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="categoryDeleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <h2 id="video-category-delete-title" class="mt-2 font-serif text-2xl font-bold text-ink">Hapus kategori ini?</h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="categoryDeleteName"></p>
            <p class="form-error" x-show="categoryDeleteError" x-text="categoryDeleteError" x-cloak></p>
            <div class="mt-6 flex justify-center gap-3">
                <button class="admin-btn admin-btn-ghost" type="button" @click="categoryDeleteOpen = false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="button" @click="deleteCategory()" :disabled="categoryDeleting">Hapus</button>
            </div>
        </div>
    </div>
</div>
@endsection
