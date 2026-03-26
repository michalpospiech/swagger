<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Spec;

use Composer\Autoload\ClassLoader;
use eSportsCZ\Swagger\Cache\CacheKeyCalculator;
use eSportsCZ\Swagger\Cache\FileCacheAdapter;
use eSportsCZ\Swagger\Contract\CacheAdapterInterface;
use eSportsCZ\Swagger\Contract\GeneratorAdapterInterface;
use eSportsCZ\Swagger\SwaggerConfig;
use OpenApi\Generator;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use function array_keys;
use function array_merge;
use function array_unique;
use function array_values;
use function class_exists;
use function count;
use function dirname;
use function file_get_contents;
use function getcwd;
use function is_array;
use function is_dir;
use function is_file;
use function json_decode;
use function md5;
use function method_exists;
use function serialize;
use function sys_get_temp_dir;

/**
 * Main entry point for OpenAPI specification generation.
 *
 * Reads SwaggerConfig, auto-detects swagger-php version, delegates to the
 * correct adapter (V3 or V4), and returns JSON or YAML output.
 *
 * PSR-4 auto-discovery reads vendor/composer/autoload_psr4.php filtered by the
 * project's own composer.json autoload namespaces to avoid scanning vendor/ and tests/.
 *
 * When cache is enabled (default), generated specs are stored using a CacheAdapterInterface.
 * The default adapter is FileCacheAdapter using the configured cache path.
 * A custom PSR-16-backed adapter (Psr16CacheAdapter) or any CacheAdapterInterface can be
 * injected as the third constructor argument.
 */
class SpecGenerator
{

	/** @var SwaggerConfig */
	private $config;

	/** @var GeneratorAdapterInterface */
	private $adapter;

	/** @var CacheAdapterInterface|null */
	private $cacheAdapter;

	/** @var CacheKeyCalculator */
	private $keyCalculator;

	/**
	 * @param SwaggerConfig $config Configuration object
	 * @param GeneratorAdapterInterface|null $adapter Optional adapter override (for testing). If null, auto-detects based on installed swagger-php version.
	 * @param CacheAdapterInterface|null $cacheAdapter Optional cache adapter. If null and cache is enabled, FileCacheAdapter is auto-constructed. If null and cache is disabled, no caching occurs.
	 */
	public function __construct(
		SwaggerConfig $config,
		?GeneratorAdapterInterface $adapter = null,
		?CacheAdapterInterface $cacheAdapter = null
	)
	{
		$this->config = $config;

		if ($adapter !== null) {
			$this->adapter = $adapter;
		} elseif (method_exists(Generator::class, 'setVersion')) {
			$this->adapter = new V4GeneratorAdapter();
		} else {
			$this->adapter = new V3GeneratorAdapter();
		}

		$this->keyCalculator = new CacheKeyCalculator();

		if ($cacheAdapter !== null) {
			$this->cacheAdapter = $cacheAdapter;
		} elseif ($this->config->isCacheEnabled()) {
			$cachePath = $this->config->getCachePath() ?? sys_get_temp_dir() . '/swagger-cache';
			$this->cacheAdapter = new FileCacheAdapter($cachePath);
		} else {
			$this->cacheAdapter = null;
		}
	}

	/**
	 * Generate OpenAPI specification string.
	 *
	 * Resolves scan paths (explicit config paths merged with PSR-4 auto-discovery),
	 * delegates scanning to the adapter, and returns the spec as JSON or YAML.
	 *
	 * When a cache adapter is active, the spec is retrieved from cache on a hit,
	 * or scanned and stored on a miss. The cache key is derived from file mtimes
	 * and config state (version, format, excludePaths).
	 *
	 * @return string JSON or YAML OpenAPI specification
	 * @throws RuntimeException If no scan paths are found or YAML dependency is missing
	 */
	public function generate(): string
	{
		$paths = $this->resolvePaths();

		if (count($paths) === 0) {
			throw new RuntimeException(
				'No scan paths configured and auto-discovery found no paths. '
				. 'Use SwaggerConfig::setScanPaths() to specify directories to scan.'
			);
		}

		// Build cache key from paths + config state
		$cacheKey = null;

		if ($this->cacheAdapter !== null) {
			$configHash = md5(serialize([
				$this->config->getVersion(),
				$this->config->getOutputFormat(),
				$this->config->getExcludePaths(),
			]));
			$cacheKey = $this->keyCalculator->calculate($paths, $configHash);
			$cached = $this->cacheAdapter->get($cacheKey);

			if ($cached !== null) {
				return $cached;
			}
		}

		// Scan and serialize
		$version = $this->config->getVersion();
		$openApi = $this->adapter->scan($paths, $this->config->getExcludePaths(), $version);

		$format = $this->config->getOutputFormat();

		if ($format === 'yaml') {
			if (!class_exists(Yaml::class)) {
				throw new RuntimeException(
					'YAML output requires symfony/yaml. Install it via: composer require symfony/yaml'
				);
			}

			$spec = $openApi->toYaml();
		} else {
			$spec = $openApi->toJson();
		}

		// Store in cache
		if ($this->cacheAdapter !== null && $cacheKey !== null) {
			$this->cacheAdapter->set($cacheKey, $spec);
		}

		return $spec;
	}

	/**
	 * Return the adapter used for scanning.
	 *
	 * Useful for introspection and testing (e.g. verifying auto-detection result).
	 */
	public function getAdapter(): GeneratorAdapterInterface
	{
		return $this->adapter;
	}

	/**
	 * Return the cache adapter in use, or null when caching is disabled.
	 *
	 * Useful for introspection and testing (e.g. verifying injected adapter).
	 */
	public function getCacheAdapter(): ?CacheAdapterInterface
	{
		return $this->cacheAdapter;
	}

	/**
	 * Resolve the final list of paths to scan.
	 *
	 * Explicit paths from config are always included when set. Auto-discovery
	 * always runs and its results are merged. Both are deduplicated with array_unique.
	 *
	 * @return array<string>
	 */
	private function resolvePaths(): array
	{
		$explicitPaths = $this->config->getScanPaths();
		$discoveredPaths = $this->discoverPsr4Paths();

		return array_values(array_unique(array_merge($explicitPaths, $discoveredPaths)));
	}

	/**
	 * Auto-discover source paths from the project's PSR-4 autoload configuration.
	 *
	 * Reads vendor/composer/autoload_psr4.php and filters to only namespaces
	 * declared in the project's own composer.json autoload.psr-4 section,
	 * avoiding vendor and test directories.
	 *
	 * @return array<string>
	 */
	private function discoverPsr4Paths(): array
	{
		$vendorDir = $this->resolveVendorDir();
		$psr4File = $vendorDir . '/composer/autoload_psr4.php';

		if (!is_file($psr4File)) {
			return [];
		}

		/** @var array<string, array<string>> $allPsr4 */
		$allPsr4 = include $psr4File;

		$projectNamespaces = $this->getProjectAutoloadNamespaces($vendorDir);

		if (count($projectNamespaces) === 0) {
			return [];
		}

		$paths = [];

		foreach ($projectNamespaces as $namespace) {
			if (!isset($allPsr4[$namespace])) {
				continue;
			}

			foreach ($allPsr4[$namespace] as $dir) {
				if (is_dir($dir)) {
					$paths[] = $dir;
				}
			}
		}

		return $paths;
	}

	/**
	 * Get namespace prefixes from the project's own composer.json autoload.psr-4 section.
	 *
	 * Only the production autoload (not autoload-dev) is included to avoid
	 * scanning test directories.
	 *
	 * @param string $vendorDir Absolute path to the vendor directory
	 * @return array<string> Namespace prefix strings (e.g. "eSportsCZ\\Swagger\\")
	 */
	private function getProjectAutoloadNamespaces(string $vendorDir): array
	{
		$composerJson = dirname($vendorDir) . '/composer.json';

		if (!is_file($composerJson)) {
			return [];
		}

		$content = file_get_contents($composerJson);

		if ($content === false) {
			return [];
		}

		$decoded = json_decode($content, true);

		if (!is_array($decoded)) {
			return [];
		}

		if (!isset($decoded['autoload']['psr-4']) || !is_array($decoded['autoload']['psr-4'])) {
			return [];
		}

		return array_keys($decoded['autoload']['psr-4']);
	}

	/**
	 * Resolve the absolute path to the Composer vendor directory.
	 *
	 * Uses ReflectionClass on Composer's ClassLoader to reliably find the vendor
	 * directory regardless of project structure.
	 *
	 * @return string Absolute path to vendor directory
	 */
	private function resolveVendorDir(): string
	{
		if (class_exists(ClassLoader::class)) {
			$reflection = new ReflectionClass(ClassLoader::class);
			$fileName = $reflection->getFileName();

			if ($fileName !== false) {
				return dirname(dirname($fileName));
			}
		}

		return getcwd() . '/vendor';
	}

}
