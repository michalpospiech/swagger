<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Cache;

use MichalPospiech\Swagger\Contract\CacheAdapterInterface;
use Psr\SimpleCache\CacheInterface;

class Psr16CacheAdapter implements CacheAdapterInterface
{

	/**
	 * @param CacheInterface $psrCache Any PSR-16 SimpleCache implementation
	 */
	public function __construct(private readonly CacheInterface $psrCache)
	{
	}

	/**
	 * Retrieve a cached value by key.
	 *
	 * @param string $key Cache key
	 * @return string|null Cached value or null on cache miss
	 */
	public function get(string $key): string|null
	{
		$value = $this->psrCache->get($key, null);

		return $value !== null ? (string) $value : null;
	}

	/**
	 * Store a value in the cache with no TTL (permanent).
	 *
	 * @param string $key Cache key
	 * @param string $value Value to cache
	 */
	public function set(string $key, string $value): void
	{
		$this->psrCache->set($key, $value, null);
	}

	/**
	 * Delete a cached entry by key.
	 *
	 * @param string $key Cache key to delete
	 */
	public function delete(string $key): void
	{
		$this->psrCache->delete($key);
	}

	/**
	 * Check whether a cache entry exists.
	 *
	 * @param string $key Cache key to check
	 * @return bool True if entry exists, false otherwise
	 */
	public function has(string $key): bool
	{
		return (bool) $this->psrCache->has($key);
	}

}
