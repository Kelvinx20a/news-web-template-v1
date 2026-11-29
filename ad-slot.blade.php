@if(config('kronika.ads.enabled'))
<div
    class="my-6 flex min-h-24 w-full items-center justify-center border border-line bg-paper-alt px-4 py-5 text-center"
    aria-label="Pariwara"
>
    <div>
        <p class="text-kicker font-bold tracking-widest text-ink-soft">
            PARIWARA / ADVERTISEMENT
        </p>
        <p class="mt-2 text-meta text-ink-soft">
            Ruang iklan format {{ $type }} · bebas layout shift
        </p>
    </div>
</div>
@endif
