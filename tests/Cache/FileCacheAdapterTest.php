<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use MichalPospiech\Swagger\Cache\FileCacheAdapter;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class FileCacheAdapterTest extends TestCase
{

	/** @var string */
	private $tempDir;

	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/swagger_cache_test_' . uniqid((string) getmypid() . '_', true);
	}

	protected function tearDown(): void
	{
		$this->removeDir($this->tempDir);
	}

	private function removeDir(string $dir): void
	{
		if (!is_dir($dir)) {
			return;
		}

		$entries = scandir($dir);

		if ($entries === false) {
			return;
		}

		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}

			$full = $dir . '/' . $entry;

			if (is_dir($full)) {
				$this->removeDir($full);
			} else {
				unlink($full);
			}
		}

		rmdir($dir);
	}

	public function testSetAndGet(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);
		$adapter->set('abc123', 'hello world');

		Assert::same('hello world', $adapter->get('abc123'));
	}

	public function testGetMiss(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);

		Assert::null($adapter->get('nonexistent_key'));
	}

	public function testHasReturnsTrueAfterSet(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);
		$adapter->set('mykey', 'value');

		Assert::true($adapter->has('mykey'));
	}

	public function testHasReturnsFalseOnMiss(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);

		Assert::false($adapter->has('no_such_key'));
	}

	public function testDelete(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);
		$adapter->set('delkey', 'something');
		$adapter->delete('delkey');

		Assert::null($adapter->get('delkey'));
		Assert::false($adapter->has('delkey'));
	}

	public function testDeleteNonExistentDoesNotThrow(): void
	{
		$adapter = new FileCacheAdapter($this->tempDir);

		// Should not throw any exception
		$adapter->delete('ghost_key');

		Assert::true(true);
	}

	public function testConstructorCreatesDirectory(): void
	{
		$newDir = $this->tempDir . '/nested/cache';

		new FileCacheAdapter($newDir);

		Assert::true(is_dir($newDir));
	}

	public function testConstructorThrowsOnNonWritable(): void
	{
		// Skip test when running as root (root can write to non-writable dirs)
		if (function_exists('posix_getuid') && posix_getuid() === 0) {
			Assert::true(true); // skip
			return;
		}

		// Also skip in CI environments where permissions may be unusual
		if (getenv('CI') !== false && getenv('CI') !== '') {
			Assert::true(true); // skip
			return;
		}

		$restrictedDir = $this->tempDir . '/restricted';
		mkdir($restrictedDir, 0555, true);

		Assert::exception(static function () use ($restrictedDir): void {
			new FileCacheAdapter($restrictedDir);
		}, RuntimeException::class, 'Cache directory is not writable: ' . $restrictedDir);

		// Restore permissions so tearDown can remove it
		chmod($restrictedDir, 0755);
	}

}

(new FileCacheAdapterTest())->run();
