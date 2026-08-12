<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * a small read-through cache for the portal's reference data.
 *
 * the public pages are read constantly and their reference data — the village
 * statistics and the letter-service catalogue — changes rarely, from a handful
 * of dashboard screens. caching the presented result removes those queries from
 * every visitor's request; the writers call {@see self::flush()} so an edit is
 * reflected on the very next page load.
 *
 * this mirrors how the Setting model already caches itself, kept in one place so
 * the keys and their invalidation cannot drift apart.
 */
final class PortalCache
{
    public const STATISTICS = 'portal.statistics';

    public const HOME_SERVICES = 'portal.home_services';

    /**
     * remember a portal dataset forever, until a writer flushes its key.
     *
     * @template T
     *
     * @param  \Closure(): T  $build
     * @return T
     */
    public static function remember(string $key, \Closure $build): mixed
    {
        return Cache::rememberForever($key, $build);
    }

    /**
     * drop one or more cached datasets after a write.
     */
    public static function flush(string ...$keys): void
    {
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }
}
