<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache pro veřejná (čtecí) data webu. Všechny klíče nesou číslo verze;
 * jakákoliv změna dat (viz CacheFlushObserver) verzi zvýší a tím je zneplatní.
 */
class PublicCache
{
    private const VERSION_KEY = 'public-cache-version';

    public static function remember(string $key, Closure $callback, int $ttl = 3600): mixed
    {
        // Do cache se ukládají jen prosté pole (ne Eloquent modely) – nezávislé na třídách a serializaci
        return Cache::remember(
            'public:'.self::version().':'.$key,
            $ttl,
            fn () => json_decode(json_encode($callback()), true),
        );
    }

    public static function flush(): void
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
