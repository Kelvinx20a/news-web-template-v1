@props(['type' => 'banner', 'wide' => false])
@if(config('kronika.ads.enabled'))
    @php
        $slotMap = [
            'leaderboard' => 'leaderboard',
            'billboard' => 'billboard',
            'in-feed banner' => 'inline',
            'banner' => 'banner',
            'inline' => 'inline',
            'rectangle' => 'rectangle',
            'halfpage' => 'halfpage',
        ];
        $slot = $slotMap[$type] ?? 'banner';
        $ad = app(\App\Services\AdResolver::class)->resolve($slot);
        $canManage = auth()->check() && auth()->user()->canManageGlobalContent();
        $slotMeta = [
            'leaderboard' => ['Leaderboard', '1200 × 200 · rasio 6:1'],
            'billboard' => ['Billboard', '970 × 250'],
            'inline' => ['In-feed', '1200 × 200 · rasio 6:1'],
            'banner' => ['Banner', '1200 × 200 · rasio 6:1'],
            'rectangle' => ['Rectangle', 'Mengikuti panel'],
            'halfpage' => ['Halfpage', 'Mengikuti aside'],
        ];
        [$slotName, $slotSize] = $slotMeta[$slot] ?? [ucfirst($slot), ''];
        $slotLabel = $slotSize !== '' ? $slotName.' · '.$slotSize : $slotName;
    @endphp
    <div class="ad-slot ad-slot--{{ $slot }} {{ $wide ? 'ad-slot--wide' : '' }} {{ $canManage ? 'ad-slot--admin' : '' }}" aria-label="SPACE IKLAN">
        @if($canManage)
            <a class="ad-slot__manage" href="{{ route('admin.ads.index', ['slot' => $slot]) }}" title="{{ __('Kelola iklan :slot', ['slot' => $slotLabel]) }}">
        @endif

        @if(! $ad || $canManage)
            <p class="ad-slot__label">SPACE IKLAN</p>
        @endif

        @if($ad)
            @if($canManage)
                <span class="ad-slot__link">
                    <img src="{{ $ad->image_url }}" alt="{{ $ad->name }}" loading="lazy" width="{{ $ad->width }}" height="{{ $ad->height }}">
                </span>
            @else
                <a class="ad-slot__link" href="{{ route('ad.click', $ad) }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="{{ $ad->name }}">
                    <img src="{{ $ad->image_url }}" alt="{{ $ad->name }}" loading="lazy" width="{{ $ad->width }}" height="{{ $ad->height }}">
                </a>
            @endif
        @else
            <span class="ad-slot__empty">{{ $canManage ? __('Klik untuk memasang iklan :slot', ['slot' => $slotLabel]) : __('Ruang iklan :slot', ['slot' => $slotLabel]) }}</span>
        @endif

        @if($canManage)
            </a>
        @endif
    </div>
@endif
