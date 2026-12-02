<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use MichalPospiech\Swagger\Cache\CacheKeyCalculator;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class CacheKeyCalculatorTest extends TestCase
{

	/** @var array<string> */
	private $tempFiles = [];

	/** @var array<string> */
	private $tempDirs = [];

	protected function tearDown(): void
	{
		foreach ($this->tempFiles as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}

		foreach (array_reverse($this->tempDirs) as $dir) {
			if (is_dir($dir)) {
				$this->removeDir($dir);
			}
		}

		$this->tempFiles = [];
		$this->tempDirs = [];
	}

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

			$full = $dir . '/' . $entry;

			if (is_dir($full)) {
				$this->removeDir($full);
			} else {
				unlink($full);
			}
		}

		rmdir($dir);
	}

	private function createTempFile(string $content = ''): string
	{
		$path = sys_get_temp_dir() . '/cache_key_test_' . uniqid((string) getmypid() . '_', true) . '.php';
		file_put_contents($path, $content);
		$this->tempFiles[] = $path;

		return $path;
	}

	private function createTempDir(): string
	{
		$path = sys_get_temp_dir() . '/cache_key_dir_' . uniqid((string) getmypid() . '_', true);
		mkdir($path, 0755, true);
		$this->tempDirs[] = $path;

		return $path;
	}

	public function testSameInputProducesSameKey(): void
	{
		$calculator = new CacheKeyCalculator();

		$file1 = $this->createTempFile('<?php // file1');
		$file2 = $this->createTempFile('<?php // file2');

		$key1 = $calculator->calculate([$file1, $file2], 'config-hash-abc');
		$key2 = $calculator->calculate([$file1, $file2], 'config-hash-abc');

		Assert::same($key1, $key2);
		Assert::same(32, strlen($key1));
	}

	public function testKeyChangesWhenMtimeChanges(): void
	{
		$calculator = new CacheKeyCalculator();

		$file = $this->createTempFile('<?php // touchable');

		$key1 = $calculator->calculate([$file], 'same-config');

		// Touch the file to update its mtime (advance by 2 seconds)
		touch($file, time() + 2);
		clearstatcache(true, $file);

		$key2 = $calculator->calculate([$file], 'same-config');

		Assert::notSame($key1, $key2);
	}

	public function testKeyChangesWhenConfigHashChanges(): void
	{
		$calculator = new CacheKeyCalculator();

		$file = $this->createTempFile('<?php // stable');

		$key1 = $calculator->calculate([$file], 'config-hash-v1');
		$key2 = $calculator->calculate([$file], 'config-hash-v2');

		Assert::notSame($key1, $key2);
	}

	public function testPathOrderDoesNotMatter(): void
	{
		$calculator = new CacheKeyCalculator();

		$file1 = $this->createTempFile('<?php // aaa');
		$file2 = $this->createTempFile('<?php // bbb');

		$key1 = $calculator->calculate([$file1, $file2], 'hash');
		$key2 = $calculator->calculate([$file2, $file1], 'hash');

		Assert::same($key1, $key2);
	}

	public function testNonExistentPathsSkipped(): void
	{
		$calculator = new CacheKeyCalculator();

		$nonExistent = sys_get_temp_dir() . '/does_not_exist_' . uniqid((string) getmypid() . '_', true);

		$result = $calculator->calculate([$nonExistent], 'config');

		Assert::type('string', $result);
		Assert::same(32, strlen($result));
	}

	public function testDirectoryIsScannedRecursively(): void
	{
		$calculator = new CacheKeyCalculator();

		$dir = $this->createTempDir();
		$subDir = $dir . '/sub';
		mkdir($subDir, 0755, true);

		$phpFile = $dir . '/Foo.php';
		$subPhpFile = $subDir . '/Bar.php';
		$txtFile = $dir . '/readme.txt';

		file_put_contents($phpFile, '<?php // foo');
		file_put_contents($subPhpFile, '<?php // bar');
		file_put_contents($txtFile, 'readme content');

		// Key using directory should be same as key using the two PHP files directly
		$keyDir = $calculator->calculate([$dir], 'hash');
		$keyFiles = $calculator->calculate([$phpFile, $subPhpFile], 'hash');

		Assert::same($keyDir, $keyFiles);
	}

}

(new CacheKeyCalculatorTest())->run();
