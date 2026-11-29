@php
    $alpine = $alpine ?? false;
@endphp
<div class="translation-fields translation-fields-compact">
    <div class="translation-intro">
        <strong>Terjemahan artikel</strong>
        <p>Bahasa Indonesia adalah versi utama. Isi kolom di bawah jika tersedia; kosongkan untuk memakai versi Indonesia. Editor isi memakai toolbar Summernote yang sama dengan isi artikel.</p>
    </div>
    @foreach(['en' => 'English', 'zh' => '中文'] as $locale => $label)
        @php
            $current = $translations[$locale] ?? null;
            $ready = old("translations.$locale.is_ready", (bool) ($current->is_ready ?? false));
        @endphp
        <details
            class="translation-group"
            @if($alpine)
                :open="form.translations.{{ $locale }}.is_ready"
                @toggle="if ($event.target.open) initTranslationEditor('{{ $locale }}')"
            @elseif($ready)
                open
            @endif
        >
            <summary>
                <span>
                    <strong>{{ $label }}</strong>
                    @if($alpine)
                        <small x-text="form.translations.{{ $locale }}.is_ready ? 'Siap tayang' : 'Belum diterjemahkan'"></small>
                    @else
                        <small>{{ $ready ? 'Siap tayang' : 'Belum diterjemahkan' }}</small>
                    @endif
                </span>
            </summary>
            <div class="translation-body">
                <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" onclick="copyArticleTranslation('{{ $locale }}')">Salin dari Bahasa Indonesia</button>
                <label class="field">
                    <span>Judul ({{ $label }})</span>
                    @if($alpine)
                        <input class="input" type="text" name="translations[{{ $locale }}][title]" x-model="form.translations.{{ $locale }}.title" placeholder="Judul versi {{ $label }}">
                    @else
                        <input class="input" type="text" name="translations[{{ $locale }}][title]" value="{{ old("translations.$locale.title", $current->title ?? '') }}" placeholder="Judul versi {{ $label }}">
                    @endif
                </label>
                <label class="field">
                    <span>Isi artikel ({{ $label }})</span>
                    @if($alpine)
                        <textarea class="translation-editor" name="translations[{{ $locale }}][body]" x-ref="translationBody{{ strtoupper($locale) }}" x-model="form.translations.{{ $locale }}.body"></textarea>
                    @else
                        <textarea class="translation-editor" name="translations[{{ $locale }}][body]">{{ old("translations.$locale.body", $current->body ?? '') }}</textarea>
                    @endif
                </label>
                <label class="translation-ready">
                    <input type="hidden" name="translations[{{ $locale }}][is_ready]" value="0">
                    @if($alpine)
                        <input type="checkbox" name="translations[{{ $locale }}][is_ready]" value="1" x-model="form.translations.{{ $locale }}.is_ready">
                    @else
                        <input type="checkbox" name="translations[{{ $locale }}][is_ready]" value="1" @checked($ready)>
                    @endif
                    Siap tayang
                </label>
            </div>
        </details>
    @endforeach
</div>
