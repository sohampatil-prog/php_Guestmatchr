<?php
// Redis cache helper.
//
// Design goals:
// 1. The app must NEVER crash because Redis is down — every method
//    degrades gracefully to "no cache" (falls through to MySQL).
// 2. One-line caching in services via remember():
//        RedisCache::remember('key', 300, fn () => expensiveQuery());
// 3. All values are stored as JSON so arrays round-trip cleanly.

namespace App\Config;

use Predis\Client;

class RedisCache
{
    private static ?Client $client = null;
    private static bool $unavailable = false;

    public static function getClient(): ?Client
    {
        if (self::$unavailable) {
            return null;
        }

        if (self::$client === null) {
            try {
                self::$client = new Client([
                    'scheme'  => 'tcp',
                    'host'    => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
                    'port'    => (int) ($_ENV['REDIS_PORT'] ?? 6379),
                    'timeout' => 1.0, // don't hang requests if Redis is unreachable
                ]);
                self::$client->ping();
            } catch (\Exception $e) {
                // Remember the failure for this request so we don't
                // retry (and time out) on every single cache call.
                self::$client      = null;
                self::$unavailable = true;
            }
        }

        return self::$client;
    }

    // Namespace every key so you can share one Redis instance
    // between apps / environments without collisions.
    private static function prefixed(string $key): string
    {
        $prefix = $_ENV['REDIS_PREFIX'] ?? 'guestmatchr';
        return "{$prefix}:{$key}";
    }

    /**
     * Read a cached value. Returns null on miss OR if Redis is down.
     * Stored values are JSON, so you get back arrays/scalars.
     */
    public static function get(string $key): mixed
    {
        $redis = self::getClient();
        if (!$redis) {
            return null;
        }

        try {
            $raw = $redis->get(self::prefixed($key));
            return $raw === null ? null : json_decode($raw, true);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Cache a value with a TTL (seconds). Silently no-ops if Redis is down.
     */
    public static function set(string $key, mixed $value, ?int $ttl = null): void
    {
        $redis = self::getClient();
        if (!$redis) {
            return;
        }

        $ttl ??= (int) ($_ENV['CACHE_TTL'] ?? 300);

        try {
            $redis->setex(self::prefixed($key), $ttl, json_encode($value));
        } catch (\Exception $e) {
            // ignore — cache is best-effort
        }
    }

    /**
     * The main workhorse: return the cached value if present,
     * otherwise run $callback, cache its result, and return it.
     *
     *   $matches = RedisCache::remember("matches:user:5", 300, fn () => $repo->findByHostId(5));
     */
    public static function remember(string $key, ?int $ttl, callable $callback): mixed
    {
        $cached = self::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $fresh = $callback();

        // Don't cache null — a null result usually means "not found"
        // and we want the next request to re-check the database.
        if ($fresh !== null) {
            self::set($key, $fresh, $ttl);
        }

        return $fresh;
    }

    /**
     * Delete one or more keys (cache invalidation after writes).
     */
    public static function forget(string ...$keys): void
    {
        $redis = self::getClient();
        if (!$redis || $keys === []) {
            return;
        }

        try {
            $redis->del(array_map([self::class, 'prefixed'], $keys));
        } catch (\Exception $e) {
            // ignore
        }
    }
}
