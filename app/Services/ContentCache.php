<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ContentCache
{
    public const ADS_VERSION = 'content:ads:version';
    public const VIDEOS_VERSION = 'content:videos:version';

    public static function version(string $key): int
    {
        try {
            return (int) Cache::store('content')->get($key, 1);
        } catch (\Throwable) {
            return 1;
        }
    }

    public static function bump(string $key): void
    {
        try {
            $store = Cache::store('content');
            $store->forever($key, self::version($key) + 1);
        } catch (\Throwable) {
            // Cache must never break public requests or admin writes.
        }
    }
}
