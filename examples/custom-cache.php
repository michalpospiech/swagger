<?php declare(strict_types = 1);

/**
 * Custom PSR-16 cache adapter example.
 *
 * When your project already has a PSR-16 cache (Redis, Memcached, APCu, etc.),
 * you can inject it into SpecGenerator via Psr16CacheAdapter instead of using
 * the default FileCacheAdapter.
 *
 * Replace `YourApp\RedisCache` with any class that implements
 * Psr\SimpleCache\CacheInterface.
 *
 * In Nette projects the swap is automatic - see examples/nette-config-full.neon.
 */

require __DIR__ . '/../vendor/autoload.php';

use MichalPospiech\Swagger\Cache\Psr16CacheAdapter;
use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/../src/Api']);

// Replace this with your actual PSR-16 cache implementation.
// $psr16Cache = new YourApp\RedisCache();

// For illustration, use a simple in-memory stub that satisfies the interface:
$psr16Cache = new class implements \Psr\SimpleCache\CacheInterface {
    /** @var array<string, mixed> */
    private $store = [];

    public function get($key, $default = null) { return $this->store[$key] ?? $default; }
    public function set($key, $value, $ttl = null): bool { $this->store[$key] = $value; return true; }
    public function delete($key): bool { unset($this->store[$key]); return true; }
    public function clear(): bool { $this->store = []; return true; }
    public function getMultiple($keys, $default = null): iterable { foreach ($keys as $k) { yield $k => $this->get($k, $default); } }
    public function setMultiple($values, $ttl = null): bool { foreach ($values as $k => $v) { $this->set($k, $v, $ttl); } return true; }
    public function deleteMultiple($keys): bool { foreach ($keys as $k) { $this->delete($k); } return true; }
    public function has($key): bool { return array_key_exists($key, $this->store); }
};

$cacheAdapter = new Psr16CacheAdapter($psr16Cache);

// Inject the PSR-16 adapter as the third constructor argument.
// The second argument (null) triggers automatic swagger-php version detection.
$generator = new SpecGenerator($config, null, $cacheAdapter);
$json      = $generator->generate();

header('Content-Type: application/json; charset=UTF-8');
echo $json;
