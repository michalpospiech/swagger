<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use MichalPospiech\Swagger\Cache\Psr16CacheAdapter;
use MichalPospiech\Swagger\Contract\CacheAdapterInterface;
use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class SpecGeneratorCacheTest extends TestCase
{

	/** @var string */
	private $fixtureDir;

	/** @var string */
	private $tempCacheDir;

	public function setUp(): void
	{
		$this->fixtureDir = __DIR__ . '/../Fixtures/Annotations';
		$this->tempCacheDir = sys_get_temp_dir() . '/swagger_gen_cache_test_' . uniqid((string) getmypid() . '_', true);
	}

	public function tearDown(): void
	{
		if (is_dir($this->tempCacheDir)) {
			$this->removeDir($this->tempCacheDir);
		}
	}

	/**
	 * CACHE-01: Second generate() call returns from cache without calling set() again.
	 */
	public function testCacheHitSkipsSecondScan(): void
	{
		$storage = [];
		$setCalls = 0;

		$spy = new class ($storage, $setCalls) implements CacheAdapterInterface {

			/** @var array<string, string> */
			private $storage;

			/** @var int */
			private $setCalls;

			/**
			 * @param array<string, string> $storage
			 * @param int $setCalls
			 */
			public function __construct(array &$storage, int &$setCalls)
			{
				$this->storage = &$storage;
				$this->setCalls = &$setCalls;
			}

			public function get(string $key): ?string
			{
				return $this->storage[$key] ?? null;
			}

			public function set(string $key, string $value): void
			{
				$this->storage[$key] = $value;
				$this->setCalls++;
			}

			public function delete(string $key): void
			{
				unset($this->storage[$key]);
			}

			public function has(string $key): bool
			{
				return isset($this->storage[$key]);
			}

		};

		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config, null, $spy);

		// First call: cache miss → scan → set()
		$result1 = $generator->generate();
		Assert::same(1, $setCalls, 'First generate() must call set() exactly once');

		// Second call: cache hit → no scan → no set()
		$result2 = $generator->generate();
		Assert::same(1, $setCalls, 'Second generate() must NOT call set() again (cache hit)');
		Assert::same($result1, $result2, 'Both calls must return identical spec');
	}

	/**
	 * CACHE-02: Touching a source file (mtime change) causes cache miss and re-scan.
	 *
	 * Creates a temporary fixture directory containing a copy of SampleController.php
	 * so we can safely modify its mtime without affecting other parallel test processes.
	 * The copy uses the same namespace so swagger-php can load it via the registered autoloader.
	 */
	public function testCacheMissAfterMtimeChange(): void
	{
		// Create an isolated temp fixture directory for this test
		$tempFixtureDir = sys_get_temp_dir() . '/swagger_mtime_test_' . uniqid((string) getmypid() . '_', true);
		mkdir($tempFixtureDir, 0755, true);

		// Copy the working fixture file into our temp dir so we can safely touch() it
		$sourceFile = $this->fixtureDir . '/SampleController.php';
		$tempFixtureFile = $tempFixtureDir . '/SampleController.php';
		Assert::true(copy($sourceFile, $tempFixtureFile), 'Must be able to copy fixture file');

		// Record initial mtime
		$originalMtime = filemtime($tempFixtureFile);
		Assert::true($originalMtime !== false, 'Must be able to read fixture mtime');

		$setCalls = 0;
		$capturedKeys = [];
		$storage = [];

		$recordingAdapter = new class ($storage, $setCalls, $capturedKeys) implements CacheAdapterInterface {

			/** @var array<string, string> */
			private $storage;

			/** @var int */
			private $setCalls;

			/** @var array<string> */
			private $capturedKeys;

			/**
			 * @param array<string, string> $storage
			 * @param int $setCalls
			 * @param array<string> $capturedKeys
			 */
			public function __construct(array &$storage, int &$setCalls, array &$capturedKeys)
			{
				$this->storage = &$storage;
				$this->setCalls = &$setCalls;
				$this->capturedKeys = &$capturedKeys;
			}

			public function get(string $key): ?string
			{
				return $this->storage[$key] ?? null;
			}

			public function set(string $key, string $value): void
			{
				$this->storage[$key] = $value;
				$this->setCalls++;
				$this->capturedKeys[] = $key;
			}

			public function delete(string $key): void
			{
				unset($this->storage[$key]);
			}

			public function has(string $key): bool
			{
				return isset($this->storage[$key]);
			}

		};

		try {
			$config = new SwaggerConfig();
			$config->setScanPaths([$tempFixtureDir]);

			$generator = new SpecGenerator($config, null, $recordingAdapter);

			// First generate: cache miss → scan → set()
			$generator->generate();
			Assert::same(1, $setCalls, 'First generate() must call set() once');

			// Bump mtime forward by 60 seconds (no sleep needed)
			touch($tempFixtureFile, (int) $originalMtime + 60);
			clearstatcache(true, $tempFixtureFile);

			// Second generate: mtime changed → different key → cache miss → set() again
			$generator->generate();
			Assert::same(2, $setCalls, 'After mtime change, second generate() must call set() again');

			// The two cache keys must be different
			Assert::true(count($capturedKeys) === 2, 'Must have recorded exactly 2 set() calls');
			Assert::notSame($capturedKeys[0], $capturedKeys[1], 'Cache keys must differ after mtime change');
		} finally {
			if (is_dir($tempFixtureDir)) {
				$this->removeDir($tempFixtureDir);
			}
		}
	}

	/**
	 * CACHE-03: Custom cache path via SwaggerConfig::setCachePath() is used by FileCacheAdapter.
	 */
	public function testCustomCachePath(): void
	{
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);
		$config->setCachePath($this->tempCacheDir);

		// No explicit adapter — should auto-construct FileCacheAdapter with tempCacheDir
		$generator = new SpecGenerator($config);
		$generator->generate();

		Assert::true(is_dir($this->tempCacheDir), 'Custom cache directory must have been created');
		$cacheFiles = glob($this->tempCacheDir . '/*.cache');
		Assert::true(
			is_array($cacheFiles) && count($cacheFiles) >= 1,
			'At least one .cache file must exist in custom cache dir'
		);
	}

	/**
	 * CACHE-04: PSR-16 adapter injected via Psr16CacheAdapter is used by SpecGenerator.
	 */
	public function testPsr16AdapterInjection(): void
	{
		$setCallCount = 0;
		$psr16Storage = [];

		$psr16Stub = new class ($psr16Storage, $setCallCount) implements \Psr\SimpleCache\CacheInterface {

			/** @var array<string, mixed> */
			private $storage;

			/** @var int */
			private $setCallCount;

			/**
			 * @param array<string, mixed> $storage
			 * @param int $setCallCount
			 */
			public function __construct(array &$storage, int &$setCallCount)
			{
				$this->storage = &$storage;
				$this->setCallCount = &$setCallCount;
			}

			public function getSetCallCount(): int
			{
				return $this->setCallCount;
			}

			/**
			 * @param string $key
			 * @param mixed $default
			 * @return mixed
			 */
			public function get($key, $default = null)
			{
				return $this->storage[$key] ?? $default;
			}

			/**
			 * @param string $key
			 * @param mixed $value
			 * @param int|\DateInterval|null $ttl
			 * @return bool
			 */
			public function set($key, $value, $ttl = null): bool
			{
				$this->storage[$key] = $value;
				$this->setCallCount++;

				return true;
			}

			/**
			 * @param string $key
			 * @return bool
			 */
			public function delete($key): bool
			{
				unset($this->storage[$key]);

				return true;
			}

			public function clear(): bool
			{
				$this->storage = [];

				return true;
			}

			/**
			 * @param iterable<string> $keys
			 * @param mixed $default
			 * @return iterable<string, mixed>
			 */
			public function getMultiple($keys, $default = null): array
			{
				$result = [];

				foreach ($keys as $key) {
					$result[$key] = $this->storage[$key] ?? $default;
				}

				return $result;
			}

			/**
			 * @param iterable<string, mixed> $values
			 * @param int|\DateInterval|null $ttl
			 * @return bool
			 */
			public function setMultiple($values, $ttl = null): bool
			{
				foreach ($values as $key => $value) {
					$this->storage[$key] = $value;
					$this->setCallCount++;
				}

				return true;
			}

			/**
			 * @param iterable<string> $keys
			 * @return bool
			 */
			public function deleteMultiple($keys): bool
			{
				foreach ($keys as $key) {
					unset($this->storage[$key]);
				}

				return true;
			}

			/**
			 * @param string $key
			 * @return bool
			 */
			public function has($key): bool
			{
				return isset($this->storage[$key]);
			}

		};

		$adapter = new Psr16CacheAdapter($psr16Stub);

		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config, null, $adapter);

		// First call: miss → scan → psr16 set() called once
		$generator->generate();
		Assert::same(1, $setCallCount, 'First generate() must call PSR-16 set() exactly once');

		// Second call: hit → no set()
		$generator->generate();
		Assert::same(1, $setCallCount, 'Second generate() must NOT call PSR-16 set() again');

		// Verify injected adapter is accessible
		Assert::same($adapter, $generator->getCacheAdapter(), 'getCacheAdapter() must return the injected Psr16CacheAdapter');
	}

	/**
	 * CACHE-05: When cache is disabled, getCacheAdapter() returns null and generate() still works.
	 */
	public function testCacheDisabledAlwaysScans(): void
	{
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);
		$config->disableCache();

		$generator = new SpecGenerator($config);

		Assert::null($generator->getCacheAdapter(), 'getCacheAdapter() must return null when cache is disabled');

		// Both calls must succeed without error
		$result1 = $generator->generate();
		$result2 = $generator->generate();

		Assert::type('string', $result1);
		Assert::type('string', $result2);
		Assert::true(strlen($result1) > 0, 'First result must not be empty');
		Assert::true(strlen($result2) > 0, 'Second result must not be empty');

		// No cache directory should have been created by SpecGenerator
		// (tempCacheDir was set in setUp but was never passed to config, so it should not exist)
		Assert::false(is_dir($this->tempCacheDir), 'Cache directory must not be created when cache is disabled');
	}

	/**
	 * Recursively remove a directory and its contents.
	 *
	 * @param string $dir Directory to remove
	 * @return void
	 */
	private function removeDir(string $dir): void
	{
		$entries = scandir($dir);

		if ($entries === false) {
			return;
		}

		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}

			$path = $dir . '/' . $entry;

			if (is_dir($path)) {
				$this->removeDir($path);
			} else {
				unlink($path);
			}
		}

		rmdir($dir);
	}

}

(new SpecGeneratorCacheTest())->run();
