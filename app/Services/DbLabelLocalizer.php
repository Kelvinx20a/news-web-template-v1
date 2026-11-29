<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Tag;
use Illuminate\Contracts\Translation\Translator;

/**
 * Nama kanal/tag yang berasal dari database mengikuti locale aktif bila ada
 * padanan di lang/*.json. Tanpa padanan, nama asli dari database dipakai.
 */
class DbLabelLocalizer
{
    /** @var array<string, string> */
    private array $cache = [];

    public function __construct(private readonly Translator $translator)
    {
    }

    public function channel(Channel $channel): string
    {
        return $this->resolve('label.channel.'.$channel->slug, (string) $channel->name);
    }

    public function tag(Tag $tag): string
    {
        return $this->resolve('label.tag.'.$tag->slug, (string) $tag->name);
    }

    private function resolve(string $key, string $fallback): string
    {
        $locale = app()->getLocale();
        if ($locale === config('kronika.default_locale')) {
            return $fallback;
        }

        $cacheKey = $locale.':'.$key;
        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        $value = $this->translator->get($key, [], $locale);
        $resolved = is_string($value) && $value !== '' && $value !== $key ? $value : $fallback;

        return $this->cache[$cacheKey] = $resolved;
    }
}
