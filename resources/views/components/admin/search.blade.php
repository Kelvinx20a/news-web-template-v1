@props([
    'value' => '',
    'placeholder' => 'Cari...',
    'label' => 'Cari',
])

<div {{ $attributes->merge(['class' => 'admin-search']) }}>
    <span class="admin-search-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
    </span>
    <input class="admin-search-input" type="search" name="q" value="{{ $value }}" placeholder="{{ $placeholder }}" aria-label="{{ $label }}">
    @if(request()->query('q') !== null && request()->query('q') !== '')
        <a class="admin-search-clear" href="{{ request()->fullUrlWithQuery(['q' => null]) }}" aria-label="Hapus pencarian">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </a>
    @endif
    <button class="admin-search-button" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
        <span>Cari</span>
    </button>
</div>
