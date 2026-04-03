<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Cache;

use eSportsCZ\Swagger\Contract\CacheAdapterInterface;
use RuntimeException;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function is_file;
use function is_writable;
use function mkdir;
use function sprintf;
use function unlink;

class FileCacheAdapter implements CacheAdapterInterface
{

	/** @var string */
	private $cacheDir;

	/**
	 * @param string $cacheDir Path to the cache directory
	 * @throws RuntimeException If the directory cannot be created or is not writable
	 */
	public function __construct(string $cacheDir)
	{
		if (!is_dir($cacheDir)) {
			$created = mkdir($cacheDir, 0755, true);

			if (!$created && !is_dir($cacheDir)) {
				throw new RuntimeException(sprintf('Cache directory could not be created: %s', $cacheDir));
			}
		}

		if (!is_writable($cacheDir)) {
			throw new RuntimeException(sprintf('Cache directory is not writable: %s', $cacheDir));
		}

		$this->cacheDir = $cacheDir;
	}

	/**
	 * Retrieve a cached value by key.
	 *
	 * @param string $key Cache key (MD5 string from CacheKeyCalculator)
	 * @return string|null Cached value or null on cache miss
	 */
	public function get(string $key): ?string
	{
		$path = $this->getCacheFilePath($key);

		if (!is_file($path)) {
			return null;
		}

		$content = file_get_contents($path);

		return $content !== false ? $content : null;
	}

	/**
	 * Store a value in the cache.
	 *
	 * @param string $key   Cache key
	 * @param string $value Value to cache
	 * @throws RuntimeException If writing fails
	 */
	public function set(string $key, string $value): void
	{
		$path = $this->getCacheFilePath($key);
		$result = file_put_contents($path, $value);

		if ($result === false) {
			throw new RuntimeException(sprintf('Failed to write cache file: %s', $path));
		}
	}

	/**
	 * Delete a cached entry by key.
	 *
	 * @param string $key Cache key to delete
	 */
	public function delete(string $key): void
	{
		$path = $this->getCacheFilePath($key);

		if (is_file($path)) {
			unlink($path);
		}
	}

	/**
	 * Check whether a cache entry exists.
	 *
	 * @param string $key Cache key to check
	 * @return bool True if entry exists, false otherwise
	 */
	public function has(string $key): bool
	{
		return is_file($this->getCacheFilePath($key));
	}

	/**
	 * Build the full file path for a given cache key.
	 *
	 * @param string $key Cache key (MD5 - already filesystem-safe)
	 * @return string Absolute path to the cache file
	 */
	private function getCacheFilePath(string $key): string
	{
		return $this->cacheDir . '/' . $key . '.cache';
	}

}
