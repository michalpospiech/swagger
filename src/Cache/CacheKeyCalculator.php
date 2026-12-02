<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Cache;

use function filemtime;
use function is_dir;
use function is_file;
use function md5;
use function scandir;
use function sort;
use function substr;

class CacheKeyCalculator
{

	/**
	 * Calculate an MD5-based cache key from source file mtimes and a config hash.
	 *
	 * Algorithm:
	 *   1. Collect all PHP files from each path (recursively for directories,
	 *      directly for individual files). Skip non-existent paths silently.
	 *   2. Sort the file list deterministically.
	 *   3. Build a data string: "filepath:mtime;" for each file.
	 *   4. Append the config hash.
	 *   5. Return md5() of the full string.
	 *
	 * @param array<string> $scanPaths  Directories or files to include in the key
	 * @param string        $configHash Hash representing the current config state
	 * @return string 32-character MD5 hex string
	 */
	public function calculate(array $scanPaths, string $configHash): string
	{
		$files = [];

		foreach ($scanPaths as $path) {
			if (is_dir($path)) {
				$this->collectPhpFiles($path, $files);
			} elseif (is_file($path)) {
				$files[] = $path;
			}
			// Non-existent paths are silently skipped
		}

		sort($files);

		$data = '';

		foreach ($files as $file) {
			$mtime = filemtime($file);
			$data .= $file . ':' . ($mtime !== false ? $mtime : 0) . ';';
		}

		$data .= $configHash;

		return md5($data);
	}

	/**
	 * Recursively collect all PHP files from a directory.
	 *
	 * @param string        $dir   Directory to scan
	 * @param array<string> $files Accumulated file list (passed by reference)
	 */
	private function collectPhpFiles(string $dir, array &$files): void
	{
		$entries = scandir($dir);

		if ($entries === false) {
			return;
		}

		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}

			$fullPath = $dir . '/' . $entry;

			if (is_dir($fullPath)) {
				$this->collectPhpFiles($fullPath, $files);
			} elseif (is_file($fullPath) && substr($entry, -4) === '.php') {
				$files[] = $fullPath;
			}
		}
	}

}
