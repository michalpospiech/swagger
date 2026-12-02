<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Tests\DI\Fixtures;

use Psr\SimpleCache\CacheInterface;

/**
 * No-op PSR-16 CacheInterface stub for DI extension tests.
 * Used to verify that SwaggerExtension's PSR-16 auto-discovery replaces FileCacheAdapter with Psr16CacheAdapter.
 */
class FakePsr16Cache implements CacheInterface
{

	/** @var array<string, mixed> */
	private $store = [];

	/**
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public function get($key, $default = null)
	{
		return isset($this->store[$key]) ? $this->store[$key] : $default;
	}

	/**
	 * @param string $key
	 * @param mixed $value
	 * @param int|\DateInterval|null $ttl
	 * @return bool
	 */
	public function set($key, $value, $ttl = null)
	{
		$this->store[$key] = $value;

		return true;
	}

	/**
	 * @param string $key
	 * @return bool
	 */
	public function delete($key)
	{
		unset($this->store[$key]);

		return true;
	}

	/**
	 * @return bool
	 */
	public function clear()
	{
		$this->store = [];

		return true;
	}

	/**
	 * @param iterable $keys
	 * @param mixed $default
	 * @return iterable
	 */
	public function getMultiple($keys, $default = null)
	{
		$result = [];

		foreach ($keys as $key) {
			$result[$key] = $this->get($key, $default);
		}

		return $result;
	}

	/**
	 * @param iterable $values
	 * @param int|\DateInterval|null $ttl
	 * @return bool
	 */
	public function setMultiple($values, $ttl = null)
	{
		foreach ($values as $key => $value) {
			$this->set($key, $value, $ttl);
		}

		return true;
	}

	/**
	 * @param iterable $keys
	 * @return bool
	 */
	public function deleteMultiple($keys)
	{
		foreach ($keys as $key) {
			$this->delete($key);
		}

		return true;
	}

	/**
	 * @param string $key
	 * @return bool
	 */
	public function has($key)
	{
		return isset($this->store[$key]);
	}

}
