@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="adManager({
        storeAction: @js(route('admin.ads.store')),
        baseAction: @js(url('/admin/iklan')),
        slots: @js($slots),
        sizes: @js($sizes),
        ads: @js($adPayload),
        hasErrors: @js($errors->any()),
        old: @js($oldAd),
        errors: @js($errors->all()),
        filterSlot: @js((string) $filterSlot),
        filterStatus: @js((string) $filterStatus),
        initialOpen: @js(request()->has('create') ? 'create' : (request()->filled('edit') ? 'edit' : '')),
        initialEdit: @js($initialEdit),
    })"
    @keydown.escape.window="handleEscape()"
    @keydown.ctrl.enter.window.prevent="submitForm()"
    @keydown.meta.enter.window.prevent="submitForm()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div class="ads-hero">
        <div class="ads-hero__copy">
            <p class="ads-hero__kicker">PUSAT KAMPANYE</p>
            <h1>Iklan</h1>
            <p class="ads-hero__lead">Kelola gambar, ukuran, tautan, dan masa tayang setiap ruang iklan dari satu tempat.</p>
            <div class="ads-hero__metrics">
                <div><strong>{{ $stats['total'] }}</strong><span>Total iklan</span></div>
                <div><strong>{{ $stats['active'] }}</strong><span>Aktif</span></div>
                <div><strong>{{ number_format($stats['impressions']) }}</strong><span>Tayangan</span></div>
                <div><strong>{{ number_format($stats['clicks']) }}</strong><span>Klik</span></div>
            </div>
        </div>
        <button class="admin-btn admin-btn-dark ads-hero__cta" type="button" @click="openCreate()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Iklan
        </button>
    </div>

    <div class="ads-slot-grid" aria-label="Ringkasan slot iklan">
        @foreach($slotSummaries as $slot)
            <a
                class="ads-slot-card {{ $slot['active'] > 0 ? 'is-live' : '' }}"
                href="{{ route('admin.ads.index', array_filter(['slot' => $slot['slot'], 'status' => $filterStatus])) }}"
            >
                <span class="ads-slot-card__top">
                    <span class="ads-slot-card__label">{{ $slot['label'] }}</span>
                    <span class="ads-slot-card__dot" aria-hidden="true"></span>
                </span>
                <span class="ads-slot-card__size">{{ $slot['size'] }} &middot; {{ $slot['ratio'] }}</span>
                <span class="ads-slot-card__meta">{{ $slot['active'] }} aktif dari {{ $slot['total'] }} iklan</span>
            </a>
        @endforeach
    </div>

    <form class="admin-filter-bar" method="GET" action="{{ route('admin.ads.index') }}" x-ref="filterForm">
        <x-admin.search :value="$q" placeholder="Cari nama iklan..." label="Cari iklan" class="admin-search-article" />
        <x-admin.filter-select
            name="slot"
            model="filterSlot"
            open="filterSlotOpen"
            kind="slot"
            label="Filter slot"
            all-label="Semua slot"
            width="lg:w-56"
            :options="collect($slots)->map(fn ($slot) => ['value' => $slot, 'label' => ucfirst($slot)])->values()->all()"
        />
        <x-admin.filter-select
            name="status"
            model="filterStatus"
            open="filterStatusOpen"
            kind="status"
            label="Filter status"
            all-label="Semua status"
            width="lg:w-44 admin-filter-status"
            :options="[['value' => 'active', 'label' => 'Aktif'], ['value' => 'inactive', 'label' => 'Nonaktif']]"
        />
    </form>

    <x-admin.bulk
        :action="route('admin.ads.bulkDestroy')"
        :clear-action="route('admin.ads.clear')"
        :ids="$ids"
        :label="'iklan'"
        :total="$total"
    >
        <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-paper-alt text-xs uppercase tracking-wide text-ink-soft">
                        <tr>
                            <th class="w-12 px-4 py-3"><span class="sr-only">Pilih</span></th>
                            <th class="px-4 py-3">Iklan</th>
                            <th class="px-4 py-3">Slot &amp; ukuran</th>
                            <th class="px-4 py-3">Masa tayang</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Statistik</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ads as $ad)
                            <tr
                                class="admin-row border-t border-line align-middle"
                                :class="isSelected({{ $ad->id }}) && 'is-selected'"
                                tabindex="0"
                                role="button"
                                aria-label="Ubah iklan {{ $ad->name }}"
                                @click="if (!$event.target.closest('a, button, form, input, label')) openEdit(@js($adPayload[$loop->index]))"
                                @keydown.enter.prevent="openEdit(@js($adPayload[$loop->index]))"
                            >
                                <td class="px-4 py-3">
                                    <input class="bulk-checkbox" type="checkbox" :checked="isSelected({{ $ad->id }})" @change="toggleSelected({{ $ad->id }})" aria-label="Pilih iklan {{ $ad->name }}">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img class="h-12 w-20 rounded border border-line object-contain" src="{{ $ad->image_url }}" alt="{{ $ad->name }}" loading="lazy">
                                        <div class="min-w-0">
                                            <strong class="row-title block truncate font-semibold text-ink">{{ $ad->name }}</strong>
                                            <span class="text-xs text-ink-soft">{{ $ad->is_active ? 'Siap tayang' : 'Disimpan sebagai nonaktif' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ ucfirst($ad->slot) }}<br><span class="meta">{{ $ad->width }}×{{ $ad->height }}</span></td>
                                <td class="px-4 py-3 meta">{{ $ad->starts_at?->format('d M Y H:i') ?? 'Sekarang' }}<br>{{ $ad->ends_at?->format('d M Y H:i') ?? 'Selamanya' }}</td>
                                <td class="px-4 py-3"><span class="status-pill {{ $ad->is_active ? 'is-on' : 'is-off' }}"><i></i>{{ $ad->status_label }}</span></td>
                                <td class="px-4 py-3 meta">{{ $ad->impressions }} tayang<br>{{ $ad->clicks }} klik</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-nowrap items-center gap-2 whitespace-nowrap">
                                        <form method="POST" action="{{ route('admin.ads.toggle', $ad) }}" data-loading-label="Mengubah status...">
                                            @csrf
                                            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="submit">{{ $ad->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click="openEdit(@js($adPayload[$loop->index]))">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                            Ubah
                                        </button>
                                        <button class="admin-btn admin-btn-sm admin-btn-soft-red" type="button" @click="deleteAction = @js(route('admin.ads.destroy', $ad)); deleteTitle = @js($ad->name); deleteOpen = true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="admin-empty" colspan="7">Belum ada iklan. Slot menampilkan placeholder berdasarkan ukurannya.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line p-4">{{ $ads->links() }}</div>
        </section>
    </x-admin.bulk>

    {{-- Modal iklan --}}
    <div class="modal-overlay" x-show="formOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="ad-modal-title">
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
                    <p class="modal-kicker" x-text="editing ? 'EDIT IKLAN' : 'IKLAN BARU'"></p>
                    <h2 id="ad-modal-title" class="modal-title" x-text="editing ? 'Ubah Iklan' : 'Tambah Iklan'"></h2>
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
                x-ref="adForm"
                data-loading-label="Menyimpan iklan..."
            >
                @csrf
                <input type="hidden" name="_method" x-bind:value="editing ? 'PUT' : 'POST'">
                <input type="hidden" name="id" x-bind:value="form.id || ''">

                <template x-if="errors.length">
                    <div class="ad-form-errors" role="alert">
                        <strong>Iklan belum tersimpan.</strong>
                        <ul>
                            <template x-for="(message, index) in errors" :key="index">
                                <li x-text="message"></li>
                            </template>
                        </ul>
                        <p>Periksa kembali isian di bawah, lalu simpan lagi.</p>
                    </div>
                </template>

                <div class="form-guide">
                    <span class="form-guide-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M8 8h7M8 12h5"/></svg>
                    </span>
                    <div>
                        <strong>Panduan pengisian</strong>
                            <p>1 Identitas &rarr; 2 Gambar &rarr; 3 Penayangan. Horizontal memakai rasio 6:1 (1200 × 200); Rectangle dan Halfpage mengikuti panel.</p>
                    </div>
                </div>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">01</b>
                        <div>
                            <p class="section-title">INFORMASI IKLAN</p>
                            <p class="section-hint">Nama, slot, dan tautan tujuan. Kolom bertanda <i class="req">*</i> wajib diisi.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label class="field">
                            <span>Nama iklan <i class="req">*</i></span>
                            <input class="input" type="text" name="name" x-model="form.name" maxlength="80" placeholder="Nama kampanye" required>
                        </label>
                        <label class="field">
                            <span>Slot <i class="req">*</i></span>
                            <select class="input" name="slot" x-model="form.slot" required>
                                <template x-for="slot in slots" :key="slot">
                                    <option :value="slot" x-text="slot.charAt(0).toUpperCase() + slot.slice(1)"></option>
                                </template>
                            </select>
                        </label>
                        <label class="field sm:col-span-2">
                            <span>URL tujuan <i class="req">*</i></span>
                            <input class="input" type="url" name="target_url" x-model="form.target_url" maxlength="1000" placeholder="https://..." required>
                            <small class="text-xs font-normal text-ink-soft">Tautan harus diawali http:// atau https://.</small>
                        </label>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">02</b>
                        <div>
                            <p class="section-title">GAMBAR IKLAN</p>
                            <p class="section-hint">JPEG, JPG, PNG, WebP, AVIF, atau GIF maksimal 5 MB. Pratinjau dikunci mengikuti rasio slot.</p>
                        </div>
                    </div>
                    <div
                        class="profile-upload-card profile-upload-card--stacked"
                        data-upload-zone
                        x-ref="imageZone"
                        :class="imageName && 'is-dragging'"
                        @dragover.prevent
                        @drop.prevent="if ($event.dataTransfer?.files?.length) { $refs.imageInput.files = $event.dataTransfer.files; $refs.imageInput.dispatchEvent(new Event('change', { bubbles: true })); }"
                        @click="if (!$event.target.closest('button, label, input')) $refs.imageInput.click()"
                    >
                        <div class="ad-preview" :style="previewStyle">
                            <template x-if="form.image_preview">
                                <img :src="form.image_preview" alt="Pratinjau iklan">
                            </template>
                            <span class="ad-preview__empty" x-show="!form.image_preview" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 17 5-5 3 3 3-4 5 6"/></svg>
                                <b x-text="slotLabel"></b>
                                <small x-text="slotSize"></small>
                            </span>
                        </div>
                        <div class="ad-upload-row">
                            <div class="profile-upload-copy">
                                <strong>Gambar iklan</strong>
                                <span x-text="imageName || 'Tarik gambar ke sini atau pilih dari perangkat'"></span>
                                <small x-text="imageSize ? 'Ukuran asli: ' + imageSize + ' · slot ' + slotLabel + ' (' + slotSize + ')' : 'JPEG, JPG, PNG, WebP, AVIF, GIF · maksimal 5 MB'"></small>
                            </div>
                            <div class="profile-upload-actions">
                                <label class="admin-btn admin-btn-sm admin-btn-ghost" for="ad-image" x-text="editing ? 'Ganti gambar' : 'Pilih gambar'"></label>
                                <input class="sr-only" id="ad-image" x-ref="imageInput" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" :required="!editing" @change="imageSelected($event)">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="form-section form-section-final">
                    <div class="section-heading">
                        <b class="section-badge">03</b>
                        <div>
                            <p class="section-title">PENAYANGAN</p>
                            <p class="section-hint">Atur masa tayang, urutan, dan status iklan.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label class="field">
                            <span>Mulai tayang</span>
                            <input class="input" type="datetime-local" name="starts_at" x-model="form.starts_at">
                        </label>
                        <label class="field">
                            <span>Selesai tayang</span>
                            <input class="input" type="datetime-local" name="ends_at" x-model="form.ends_at">
                        </label>
                        <label class="field">
                            <span>Prioritas</span>
                            <input class="input" type="number" name="sort_order" x-model="form.sort_order" min="0" max="65535">
                            <small class="text-xs font-normal text-ink-soft">Angka lebih kecil tampil lebih dulu jika ada beberapa iklan aktif di slot yang sama.</small>
                        </label>
                        <div class="field sm:col-span-2">
                            <span>Status iklan</span>
                            <label class="account-toggle" :class="form.is_active ? 'is-on' : 'is-off'">
                                <input class="sr-only" type="checkbox" name="is_active" value="1" x-model="form.is_active">
                                <span class="account-toggle-track"><span class="account-toggle-knob"></span></span>
                                <span class="account-toggle-copy">
                                    <strong x-text="form.is_active ? 'Iklan Aktif' : 'Iklan Nonaktif'"></strong>
                                    <small x-text="form.is_active ? 'Iklan siap tayang pada slot terpilih.' : 'Iklan disimpan tetapi tidak ditayangkan.'"></small>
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

    {{-- Modal hapus iklan --}}
    <div class="modal-overlay" x-show="deleteOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="ad-delete-title">
        <div class="modal-backdrop" @click="deleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="deleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="deleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="ad-delete-title" class="mt-4 font-serif text-2xl font-bold text-ink">Pindahkan iklan ke sampah?</h2>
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
