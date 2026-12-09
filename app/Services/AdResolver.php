<?php

namespace App\Services;

use App\Models\Ad;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

/** Memilih iklan tayang per slot satu kali setiap request. */
class AdResolver
{
    /** @var array<string, Ad|null> */
    private array $resolved = [];

    public function resolve(string $slot): ?Ad
    {
        if (array_key_exists($slot, $this->resolved)) {
            return $this->resolved[$slot];
        }

        // Tangani instalasi/test sebelum migrasi iklan dijalankan.
        if (! Schema::hasTable('ads')) {
            return $this->resolved[$slot] = null;
        }

        $version = ContentCache::version(ContentCache::ADS_VERSION);
        $ad = Cache::store('content')->remember(
            "content:ads:v{$version}:slot:{$slot}",
            now()->addMinutes(10),
            fn () => Ad::forSlot($slot)->active()->applicable()->ordered()->first()
        );

        if ($ad) {
            Ad::whereKey($ad->id)->increment('impressions');
        }

        return $this->resolved[$slot] = $ad;
    }
}
