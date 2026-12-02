<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use MichalPospiech\Swagger\Cache\Psr16CacheAdapter;
use Psr\SimpleCache\CacheInterface;
use Tester\Assert;
use Tester\TestCase;

/**
 * In-memory PSR-16 stub for testing purposes.
 * Captures TTL argument passed to set() for assertion.
 */
class InMemoryPsr16Cache implements CacheInterface
{

	/** @var array<string, mixed> */
	private $store = [];

	/** @var mixed */
	public $lastSetTtl = 'NOT_SET';

	/**
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get($key, $default = null)
	{
		return array_key_exists($key, $this->store) ? $this->store[$key] : $default;
	}

	/**
	 * @param string                 $key
	 * @param mixed                  $value
	 * @param null|int|\DateInterval $ttl
	 * @return bool
	 */
	public function set($key, $value, $ttl = null)
	{
		$this->lastSetTtl = $ttl;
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
	 * @param mixed    $default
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
	 * @param iterable               $values
	 * @param null|int|\DateInterval $ttl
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
		return array_key_exists($key, $this->store);
	}

}

/**
 * @testCase
 */
class Psr16CacheAdapterTest extends TestCase
{

	public function testSetAndGet(): void
	{
		$stub = new InMemoryPsr16Cache();
		$adapter = new Psr16CacheAdapter($stub);

		$adapter->set('key1', 'value1');

		Assert::same('value1', $adapter->get('key1'));
	}

	public function testGetMiss(): void
	{
		$stub = new InMemoryPsr16Cache();
		$adapter = new Psr16CacheAdapter($stub);

		Assert::null($adapter->get('missing_key'));
	}

	public function testHas(): void
	{
		$stub = new InMemoryPsr16Cache();
		$adapter = new Psr16CacheAdapter($stub);

		Assert::false($adapter->has('mykey'));

		$adapter->set('mykey', 'data');

		Assert::true($adapter->has('mykey'));
	}

	public function testDelete(): void
	{
		$stub = new InMemoryPsr16Cache();
		$adapter = new Psr16CacheAdapter($stub);

		$adapter->set('delkey', 'todelete');
		$adapter->delete('delkey');

		Assert::null($adapter->get('delkey'));
	}

	public function testDelegatesWithNullTtl(): void
	{
		$stub = new InMemoryPsr16Cache();
		$adapter = new Psr16CacheAdapter($stub);

		// Reset sentinel before testing
		$stub->lastSetTtl = 'NOT_SET';

		$adapter->set('somekey', 'somevalue');

		Assert::null($stub->lastSetTtl);
	}

}

(new Psr16CacheAdapterTest())->run();
