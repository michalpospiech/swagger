<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Contract;

interface CacheAdapterInterface
{

	/**
	 * Retrieve a cached value by key.
	 *
	 * @param string $key Cache key (MD5 string from CacheKeyCalculator)
	 * @return string|null Cached value or null on cache miss
	 */
	public function get(string $key): ?string;

	/**
	 * Store a value in the cache.
	 *
	 * @param string $key   Cache key (MD5 string from CacheKeyCalculator)
	 * @param string $value Value to cache
	 * @return void
	 */
	public function set(string $key, string $value): void;

	/**
	 * Delete a cached entry by key.
	 *
	 * @param string $key Cache key to delete
	 * @return void
	 */
	public function delete(string $key): void;

	/**
	 * Check whether a cache entry exists.
	 *
	 * @param string $key Cache key to check
	 * @return bool True if entry exists, false otherwise
	 */
	public function has(string $key): bool;

}
