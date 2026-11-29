@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="breakingNewsManager({
        storeAction: @js(route('admin.breaking-news.store')),
        baseAction: @js(url('/admin/breaking-news')),
        clearAction: @js(route('admin.breaking-news.clear')),
        nextOrder: @js($nextOrder),
        filterSort: @js((string) $filterSort),
        sortOptions: @js($sortOptions),
        items: @js($itemPayload),
    })"
    @keydown.escape.window="handleEscape()"
    @keydown.ctrl.enter.window.prevent="submitForm()"
    @keydown.meta.enter.window.prevent="submitForm()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PENGATURAN BERANDA</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Breaking News</h1>
            <p class="mt-2 text-sm text-ink-soft">Susun teks dan tautan yang tampil bergantian di beranda. Setiap item tayang 5 detik sebelum berganti.</p>
        </div>
        <button class="admin-btn admin-btn-dark" type="button" @click="openCreate()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Breaking News
        </button>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl border border-line bg-paper shadow-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-2 p-5 pb-3">
            <h2 class="font-serif text-xl font-bold">Urutan Breaking News</h2>
            <p class="text-xs text-ink-soft">
                {{ $total }} item dalam antrean
                @if($filterQ !== '' || $filterSort !== 'order') &middot; {{ $items->count() }} ditampilkan @endif
            </p>
        </div>

        <form class="admin-filter-bar px-5" method="GET" action="{{ route('admin.breaking-news.index') }}" x-ref="filterForm">
            <x-admin.search :value="$filterQ" placeholder="Cari judul atau tautan..." label="Cari Breaking News" class="admin-search-article" />
            <x-admin.filter-select
                name="sort"
                model="filterSort"
                open="filterSortOpen"
                kind="sort"
                label="Sortir breaking news"
                all-label="Urutan tayang"
                width="lg:w-56"
                :options="collect($sortOptions)->map(fn ($option) => ['value' => $option['value'], 'label' => $option['label']])->values()->all()"
            />
            <button class="admin-btn admin-btn-sm admin-btn-dark" type="submit">Terapkan</button>
            @if($filterQ !== '' || $filterSort !== 'order')
                <a class="admin-btn admin-btn-sm admin-btn-ghost" href="{{ route('admin.breaking-news.index') }}">Atur Ulang</a>
            @endif
        </form>

        <p class="px-5 pt-3 text-xs text-ink-soft">Atur posisi tayang lewat tombol naik/turun atau kolom Urutan pada modal. Urutan dirapikan otomatis menjadi 1 sampai n.</p>

        <div class="p-5 pt-4">
            <x-admin.bulk
                :action="route('admin.breaking-news.bulkDestroy')"
                :clear-action="route('admin.breaking-news.clear')"
                :ids="$items->pluck('id')"
                label="Breaking News"
                :total="$total"
            >
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse($items as $item)
                        <div
                            class="breaking-card"
                            :class="isSelected({{ $item->id }}) && 'is-selected'"
                            tabindex="0"
                            role="button"
                            aria-label="Ubah Breaking News: {{ $item->title }}"
                            @click="if (!$event.target.closest('button, form, a, input, select')) openItem({{ $item->id }})"
                            @keydown.enter.prevent="openItem({{ $item->id }})"
                        >
                            <div class="breaking-card-head">
                                <input class="bulk-checkbox mt-0.5" type="checkbox" :checked="isSelected({{ $item->id }})" @change="toggleSelected({{ $item->id }})" aria-label="Pilih {{ $item->title }}">
                                <span class="breaking-order" aria-label="Urutan {{ (int) $item->sort_order }}">{{ str_pad((string) $item->sort_order, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="min-w-0 flex-1">
                                    <button class="breaking-title" type="button" @click.stop="openItem({{ $item->id }})" title="{{ $item->title }}">{{ $item->title }}</button>
                                    <a class="breaking-url" href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" title="{{ $item->url }}">{{ $item->url }}</a>
                                </div>
                            </div>

                            <div class="breaking-actions">
                                <form method="POST" action="{{ route('admin.breaking-news.move', $item) }}" data-loading-label="Memindahkan...">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button class="admin-btn admin-btn-sm admin-btn-ghost" type="submit" @disabled((int) $item->sort_order <= 1)>Naik</button>
                                </form>
                                <form method="POST" action="{{ route('admin.breaking-news.move', $item) }}" data-loading-label="Memindahkan...">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button class="admin-btn admin-btn-sm admin-btn-ghost" type="submit" @disabled((int) $item->sort_order >= $total)>Turun</button>
                                </form>
                                <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click.stop="openItem({{ $item->id }})">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                    Ubah
                                </button>
                            </div>

                            <div class="breaking-remove">
                                <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" @click.stop="askDelete(@js(route('admin.breaking-news.destroy', $item)), @js($item->title))">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    Hapus dari antrean
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-soft sm:col-span-2 lg:col-span-3">
                            {{ $filterQ !== '' || $filterSort !== 'order' ? 'Tidak ada item Breaking News yang cocok dengan filter ini.' : 'Belum ada item Breaking News. Tambahkan judul dan URL untuk mulai menampilkan ticker di beranda.' }}
                        </p>
                    @endforelse
                </div>
            </x-admin.bulk>
        </div>
    </section>

    <div class="modal-overlay" x-show="modalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="breaking-modal-title">
        <div class="modal-backdrop" @click="closeModal()"></div>
        <div class="modal-panel max-w-lg p-6" x-show="modalOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">PENGATURAN BERANDA</p>
                    <h2 id="breaking-modal-title" class="modal-title" x-text="editing ? 'Ubah Breaking News' : 'Tambah Breaking News'"></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="closeModal()">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <form class="mt-4 grid gap-4" method="POST" :action="formAction" x-ref="breakingForm" data-loading-label="Menyimpan breaking news...">
                @csrf
                <template x-if="editing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="form-guide">
                    <span class="form-guide-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M8 8h7M8 12h5"/></svg>
                    </span>
                    <div>
                        <strong>Panduan pengisian</strong>
                        <p>Judul singkat, tautan lengkap, lalu urutan tayang di ticker beranda.</p>
                    </div>
                </div>

                <label class="field">
                    <span>Judul <i class="req">*</i></span>
                    <input class="input" type="text" name="title" x-model="form.title" x-ref="titleInput" maxlength="255" placeholder="Judul Breaking News" required>
                </label>
                <div class="translation-fields translation-fields-compact">
                    <div class="translation-intro">
                        <strong>Terjemahan judul</strong>
                        <p>Bahasa Indonesia adalah versi utama. Isi jika tersedia; kosongkan untuk memakai judul Indonesia.</p>
                    </div>
                    @foreach(['en' => 'English', 'zh' => '中文'] as $locale => $label)
                        <details
                            class="translation-group"
                            :open="form.translations.{{ $locale }}.is_ready"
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
                                    <span>Judul ({{ $label }})</span>
                                    <input
                                        class="input"
                                        type="text"
                                        name="translations[{{ $locale }}][title]"
                                        x-ref="translationTitle{{ strtoupper($locale) }}"
                                        x-model="form.translations.{{ $locale }}.title"
                                        maxlength="255"
                                        placeholder="Judul versi {{ $label }}"
                                    >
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
                <label class="field">
                    <span>URL <i class="req">*</i></span>
                    <input class="input" type="url" name="url" x-model="form.url" maxlength="2048" placeholder="https://contoh.com/berita" required>
                    <small class="text-xs font-normal text-ink-soft">Gunakan alamat lengkap dengan http:// atau https://.</small>
                </label>
                <label class="field">
                    <span>Urutan <i class="req">*</i></span>
                    <input class="input" type="number" name="sort_order" x-model.number="form.order" min="1" max="1000" required>
                    <small class="text-xs font-normal text-ink-soft">Item lain bergeser otomatis mengikuti urutan ini.</small>
                </label>

                <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-4">
                    <button class="admin-btn admin-btn-ghost" type="button" @click="closeModal()">Batal</button>
                    <button class="admin-btn admin-btn-dark" type="submit" x-text="editing ? 'Simpan Perubahan' : 'Tambahkan'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal konfirmasi hapus --}}
    <div class="modal-overlay" x-show="deleteOpen" x-cloak role="dialog" aria-modal="true">
        <div class="modal-backdrop" @click="closeDelete()"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="deleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="closeDelete()">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 class="mt-4 font-serif text-2xl font-bold text-ink" x-text="deleteHeading"></h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="deleteTitle"></p>
            <form class="mt-6 flex justify-center gap-3" method="POST" :action="deleteAction" data-loading-label="Menghapus...">
                @csrf
                @method('DELETE')
                <button class="admin-btn admin-btn-ghost" type="button" @click="closeDelete()">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit" x-text="deleteLabel"></button>
            </form>
        </div>
    </div>
</div>
@endsection
