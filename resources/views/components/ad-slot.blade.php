@props(['type' => 'banner'])
@if(config('kronika.ads.enabled'))
    @php
        $slotMap = [
            'leaderboard' => 'leaderboard',
            'in-feed banner' => 'banner',
            'banner' => 'banner',
            'rectangle' => 'rectangle',
            'halfpage' => 'halfpage',
        ];
        $slot = $slotMap[$type] ?? 'banner';
        [$width, $height] = \App\Models\Ad::DEFAULT_SIZES[$slot];
        $ad = app(\App\Services\AdResolver::class)->resolve($slot);
    @endphp
    <div class="ad-slot ad-slot--{{ $slot }} my-6" aria-label="PARIWARA">
        <p class="text-kicker font-bold tracking-widest text-ink-soft">PARIWARA</p>
        @if($ad)
            <a class="ad-slot__link" href="{{ route('ad.click', $ad) }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="{{ $ad->name }}">
                <img src="{{ $ad->image_url }}" alt="{{ $ad->name }}" loading="lazy" width="{{ $ad->width }}" height="{{ $ad->height }}">
            </a>
        @else
            <p class="text-meta text-ink-soft">{{ __('Ruang iklan :slot', ['slot' => $type]) }} &middot; {{ $width }}&times;{{ $height }}</p>
        @endif
        @auth
            @if(auth()->user()->canManageGlobalContent())
                <a class="ad-slot__hint underline" href="{{ route('admin.ads.index') }}">{{ __('Kelola iklan') }}</a>
            @endif
        @endauth
    </div>
@endif
