@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-4xl space-y-6 p-6 lg:p-8"
    x-data="{
        imagePreview: @js(old('image_preview', $ad->exists ? $ad->image_url : '')),
        imageName: '',
        imageSize: @js($ad->width && $ad->height ? $ad->width.'×'.$ad->height : ''),
        isActive: @js((bool) old('is_active', $ad->exists ? $ad->is_active : true)),
        imageObjectUrl: null,
        imageSelected(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.imageName = file.name;
            this.imageSize = '';
            if (this.imageObjectUrl) URL.revokeObjectURL(this.imageObjectUrl);
            this.imageObjectUrl = URL.createObjectURL(file);
            this.imagePreview = this.imageObjectUrl;
            const image = new Image();
            image.onload = () => {
                if (image.naturalWidth && image.naturalHeight) {
                    this.imageSize = `${image.naturalWidth}×${image.naturalHeight}`;
                }
            };
            image.src = this.imageObjectUrl;
        },
    }"
>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">PENGATURAN TAMPILAN</p>
        <h1 class="mt-2 font-serif text-4xl font-bold text-ink">{{ $ad->exists ? 'Ubah Iklan' : 'Iklan Baru' }}</h1>
        <p class="mt-1 text-sm text-ink-soft">Ukuran iklan mengikuti gambar asli. JPEG, JPG, WebP, AVIF, atau GIF maksimal 5 MB; tautan harus diawali http:// atau https://.</p>
    </div>

    <form
        class="grid gap-5 rounded-2xl border border-line bg-paper p-6 shadow-sm"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}"
        data-loading-label="{{ $ad->exists ? 'Menyimpan perubahan...' : 'Menyimpan iklan...' }}"
    >
        @csrf
        @if($ad->exists) @method('PUT') @endif
        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <section class="form-section">
            <div class="section-heading">
                <b class="section-badge">01</b>
                <div>
                    <p class="section-title">INFORMASI IKLAN</p>
                    <p class="section-hint">Nama, slot penempatan, dan tautan tujuan iklan.</p>
                </div>
            </div>
            <div class="form-grid">
                <label class="field">
                    <span>Nama iklan <i class="req">*</i></span>
                    <input class="input" name="name" value="{{ old('name', $ad->name) }}" maxlength="80" required>
                </label>
                <label class="field">
                    <span>Slot <i class="req">*</i></span>
                    <select class="input" name="slot" required>
                        @foreach($slots as $slot)
                            <option value="{{ $slot }}" @selected(old('slot', $ad->slot) === $slot)>{{ ucfirst($slot) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field sm:col-span-2">
                    <span>URL tujuan <i class="req">*</i></span>
                    <input class="input" type="url" name="target_url" value="{{ old('target_url', $ad->target_url) }}" placeholder="https://..." required>
                </label>
            </div>
        </section>

        <section class="form-section">
            <div class="section-heading">
                <b class="section-badge">02</b>
                <div>
                    <p class="section-title">GAMBAR IKLAN</p>
                    <p class="section-hint">Ukuran gambar terbaca otomatis dari berkas yang diunggah.</p>
                </div>
            </div>
            <div
                class="profile-upload-card"
                data-upload-zone
                :class="imageName && 'is-dragging'"
                @dragover.prevent
                @drop.prevent="imageSelected({ target: { files: $event.dataTransfer?.files } })"
                @click="if (!$event.target.closest('button, label')) $refs.imageInput.click()"
            >
                <span class="profile-upload-avatar">
                    <template x-if="imagePreview"><img :src="imagePreview" alt="Pratinjau iklan"></template>
                    <span x-show="!imagePreview" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 17 5-5 3 3 3-4 5 6"/></svg>
                    </span>
                </span>
                <div class="profile-upload-copy">
                    <strong>Gambar iklan</strong>
                    <span x-text="imageName || 'Tarik gambar ke sini atau pilih dari perangkat'"></span>
                    <small x-text="imageSize ? 'Ukuran asli: ' + imageSize : 'JPEG, JPG, WebP, AVIF, GIF · maksimal 5 MB'"></small>
                </div>
                <div class="profile-upload-actions">
                    <label class="admin-btn admin-btn-sm admin-btn-ghost" for="ad-image">{{ $ad->exists ? 'Ganti gambar' : 'Pilih gambar' }}</label>
                    <input class="sr-only" id="ad-image" x-ref="imageInput" type="file" name="image" accept="image/jpeg,image/webp,image/avif,image/gif" @change="imageSelected($event)" @if(!$ad->exists) required @endif>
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
                    <input class="input" type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->format('Y-m-d\TH:i')) }}">
                </label>
                <label class="field">
                    <span>Selesai tayang</span>
                    <input class="input" type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->format('Y-m-d\TH:i')) }}">
                </label>
                <label class="field">
                    <span>Urutan</span>
                    <input class="input" type="number" name="sort_order" value="{{ old('sort_order', $ad->sort_order ?: 0) }}" min="0" max="65535">
                </label>
                <div class="field sm:col-span-2">
                    <span>Status iklan</span>
                    <label class="account-toggle" :class="isActive ? 'is-on' : 'is-off'">
                        <input class="sr-only" type="checkbox" name="is_active" value="1" x-model="isActive">
                        <span class="account-toggle-track"><span class="account-toggle-knob"></span></span>
                        <span class="account-toggle-copy">
                            <strong x-text="isActive ? 'Iklan Aktif' : 'Iklan Nonaktif'"></strong>
                            <small x-text="isActive ? 'Iklan siap tayang pada slot terpilih.' : 'Iklan disimpan tetapi tidak ditayangkan.'"></small>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-5">
            <a class="admin-btn admin-btn-ghost" href="{{ route('admin.ads.index') }}">Batal</a>
            <button class="admin-btn admin-btn-dark" type="submit">{{ $ad->exists ? 'Simpan Perubahan' : 'Simpan Iklan' }}</button>
        </div>
    </form>
</div>
@endsection
