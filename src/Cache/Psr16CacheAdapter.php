<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Cache;

use eSportsCZ\Swagger\Contract\CacheAdapterInterface;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

class Psr16CacheAdapter implements CacheAdapterInterface
{

	/** @var CacheInterface */
	private $psrCache;

	/**
	 * @param CacheInterface $psrCache Any PSR-16 SimpleCache implementation
	 */
	public function __construct(CacheInterface $psrCache)
	{
		$this->psrCache = $psrCache;
	}

	/**
	 * Retrieve a cached value by key.
	 *
	 * @param string $key Cache key
	 * @return string|null Cached value or null on cache miss
	 * @throws InvalidArgumentException
	 */
	public function get(string $key): ?string
	{
		$value = $this->psrCache->get($key, null);

		return $value !== null ? (string) $value : null;
	}

	/**
	 * Store a value in the cache with no TTL (permanent).
	 *
	 * @param string $key Cache key
	 * @param string $value Value to cache
	 * @throws InvalidArgumentException
	 */
	public function set(string $key, string $value): void
	{
		$this->psrCache->set($key, $value, null);
	}

	/**
	 * Delete a cached entry by key.
	 *
	 * @param string $key Cache key to delete
	 * @throws InvalidArgumentException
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
	 * @throws InvalidArgumentException
	 */
	public function has(string $key): bool
	{
		return (bool) $this->psrCache->has($key);
	}

}
