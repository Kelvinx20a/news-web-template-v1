@props([
    'name' => '',
    'model' => 'filter',
    'open' => 'filterOpen',
    'kind' => 'filter',
    'label' => 'Filter',
    'allLabel' => 'Semua',
    'options' => [],
    'width' => 'lg:w-52',
])

<div class="dropdown admin-filter-dropdown {{ $width }}" @click.outside="{{ $open }} = false">
    <input type="hidden" name="{{ $name }}" x-model="{{ $model }}">
    <button class="select-trigger" type="button" @click="{{ $open }} = !{{ $open }}" :aria-expanded="{{ $open }}" aria-label="{{ $label }}">
        <span x-text="filterLabel(@js($kind))"></span>
        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div class="dropdown-menu" x-show="{{ $open }}" x-cloak>
        <button class="dropdown-option" type="button" :class="!{{ $model }} && 'is-selected'" @click="chooseFilter(@js($kind), '')">
            <span class="flex-1">{{ $allLabel }}</span>
            <svg x-show="!{{ $model }}" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
        </button>
        @foreach($options as $option)
            @php
                $value = (string) ($option['value'] ?? '');
                $text = (string) ($option['label'] ?? $value);
            @endphp
            <button class="dropdown-option" type="button" :class="String({{ $model }}) === @js($value) && 'is-selected'" @click="chooseFilter(@js($kind), @js($value))">
                <span class="flex-1">{{ $text }}</span>
                <svg x-show="String({{ $model }}) === @js($value)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
            </button>
        @endforeach
    </div>
</div>
