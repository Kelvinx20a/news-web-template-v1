@php
    $alpine = $alpine ?? false;
    $badge = $badge ?? null;
@endphp
@if($canManageEditorialFlags)
    <fieldset class="editorial-flags form-section">
        <legend class="sr-only">Penempatan di Halaman Publik</legend>
        @if($badge)
            <div class="section-heading">
                <b class="section-badge">{{ $badge }}</b>
                <div>
                    <p class="section-title">PENEMPATAN DI HALAMAN PUBLIK</p>
                    <p class="section-hint">Pilih bagian beranda yang akan menampilkan artikel ini.</p>
                </div>
            </div>
        @endif
        <p class="editorial-flags-hint">Centang bagian yang akan menampilkan artikel ini, termasuk halaman Pilihan Editor. Hanya redaksi internal yang dapat mengubahnya.</p>
        <div class="editorial-flags-grid">
            @foreach([
                'is_featured' => ['Fokus Utama', 'Hero beranda'],
                'is_editors_pick' => ['Pilihan Editor', 'Muncul di beranda dan halaman Pilihan Editor'],
                'is_opinion' => ['Kolom Opini', 'Bagian opini & esai di beranda'],
                'show_in_lensa' => ['Lensa Kronika', 'Jurnalisme visual di beranda'],
            ] as $flag => $meta)
                @php
                    $flagValue = is_array($article)
                        ? (bool) ($article[$flag] ?? false)
                        : (bool) ($article->{$flag} ?? false);
                @endphp
                <label class="editorial-flag">
                    <input type="hidden" name="{{ $flag }}" value="0">
                    @if($alpine)
                        <input type="checkbox" name="{{ $flag }}" value="1" x-model="form.{{ $flag }}">
                    @else
                        <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $flagValue))>
                    @endif
                    <span><strong>{{ $meta[0] }}</strong><small>{{ $meta[1] }}</small></span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endif
