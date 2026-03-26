<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use eSportsCZ\Swagger\Contract\GeneratorAdapterInterface;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\Spec\V3GeneratorAdapter;
use eSportsCZ\Swagger\Spec\V4GeneratorAdapter;
use eSportsCZ\Swagger\SwaggerConfig;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class SpecGeneratorTest extends TestCase
{

	/** @var string */
	private $fixtureDir;

	public function setUp(): void
	{
		$this->fixtureDir = __DIR__ . '/../fixtures/Annotations';
	}

	public function testConstructorAutoDetectsAdapter(): void
	{
		$config = new SwaggerConfig();
		$generator = new SpecGenerator($config);
		$adapter = $generator->getAdapter();

		Assert::true(
			$adapter instanceof V3GeneratorAdapter || $adapter instanceof V4GeneratorAdapter,
			'Auto-detected adapter must be V3GeneratorAdapter or V4GeneratorAdapter'
		);
	}

	public function testConstructorAcceptsCustomAdapter(): void
	{
		$config = new SwaggerConfig();

		$stub = new class implements GeneratorAdapterInterface {

			/**
			 * @param array<string> $paths
			 * @param array<string> $excludePaths
			 * @param string $version
			 * @return \OpenApi\Annotations\OpenApi
			 */
			public function scan(array $paths, array $excludePaths, string $version): OpenApi\Annotations\OpenApi
			{
				$gen = new \OpenApi\Generator();

				if (method_exists($gen, 'setVersion')) {
					$gen->setVersion('3.0.0');
				}

				$result = $gen->generate($paths);

				if ($result === null) {
					throw new \RuntimeException('No OpenAPI spec generated from stub paths.');
				}

				return $result;
			}

		};

		$generator = new SpecGenerator($config, $stub);
		Assert::same($stub, $generator->getAdapter());
	}

	public function testGenerateReturnsJsonByDefault(): void
	{
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config);
		$result = $generator->generate();

		Assert::type('string', $result);
		Assert::true(strlen($result) > 0, 'Result must not be empty');
		Assert::contains('"openapi"', $result);
		Assert::notNull(json_decode($result), 'Result must be valid JSON');
	}

	public function testGenerateWithExplicitPaths(): void
	{
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config);
		$result = $generator->generate();

		Assert::contains('"openapi"', $result);
		Assert::notNull(json_decode($result), 'Result must be valid JSON');
		Assert::contains('"Test API"', $result);
	}

	public function testGenerateYamlOutputWhenSymfonyYamlAvailable(): void
	{
		if (!class_exists(\Symfony\Component\Yaml\Yaml::class)) {
			\Tester\Environment::skip('symfony/yaml not installed; skipping YAML output test');
		}

		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);
		$config->setOutputFormat('yaml');

		$generator = new SpecGenerator($config);
		$result = $generator->generate();

		Assert::type('string', $result);
		Assert::true(strlen($result) > 0, 'YAML result must not be empty');
		Assert::contains('openapi:', $result);
		Assert::notContains('"openapi"', $result, 'YAML output must not contain JSON-style keys');
	}

	public function testGenerateThrowsOnYamlWhenSymfonyYamlMissing(): void
	{
		if (class_exists(\Symfony\Component\Yaml\Yaml::class)) {
			\Tester\Environment::skip('symfony/yaml is installed; cannot test missing-yaml error path');
		}

		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);
		$config->setOutputFormat('yaml');

		$generator = new SpecGenerator($config);

		Assert::exception(
			static function () use ($generator): void {
				$generator->generate();
			},
			\RuntimeException::class,
			'%aYAML output requires symfony/yaml%a'
		);
	}

	public function testAutoDiscoveryFindsProjectSrcDir(): void
	{
		$config = new SwaggerConfig();
		// No explicit paths — rely entirely on PSR-4 auto-discovery
		$generator = new SpecGenerator($config);

		$reflection = new ReflectionClass($generator);
		$method = $reflection->getMethod('resolvePaths');
		$method->setAccessible(true);

		/** @var array<string> $paths */
		$paths = $method->invoke($generator);

		Assert::type('array', $paths);
		Assert::true(count($paths) > 0, 'Auto-discovery must find at least one path');

		// All returned paths must be real directories
		foreach ($paths as $path) {
			Assert::true(is_dir($path), 'Discovered path must be an existing directory: ' . $path);
		}
	}

	public function testExplicitPathsTakePrecedenceAndMergeWithAutoDiscovery(): void
	{
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config);

		$reflection = new ReflectionClass($generator);
		$method = $reflection->getMethod('resolvePaths');
		$method->setAccessible(true);

		/** @var array<string> $paths */
		$paths = $method->invoke($generator);

		Assert::contains($this->fixtureDir, $paths, 'Explicit path must be in resolved paths');
	}

	public function testModuleIndependence(): void
	{
		// SpecGenerator must work without any Swagger UI component
		$config = new SwaggerConfig();
		$config->setScanPaths([$this->fixtureDir]);

		$generator = new SpecGenerator($config);
		$result = $generator->generate();

		Assert::type('string', $result);
		Assert::true(strlen($result) > 0);

		// Verify SpecGenerator source has no UI namespace imports
		$sourceFile = __DIR__ . '/../../src/Spec/SpecGenerator.php';
		$source = file_get_contents($sourceFile);
		Assert::false($source === false, 'SpecGenerator source file must be readable');
		Assert::notContains(
			'eSportsCZ\\Swagger\\Ui',
			(string) $source,
			'SpecGenerator must not import any UI namespace class'
		);
	}

	public function testGenerateWithPhp8Attributes(): void
	{
		if (PHP_MAJOR_VERSION < 8) {
			\Tester\Environment::skip('PHP 8.x native attributes require PHP 8.0+; skipping on PHP ' . PHP_VERSION);
		}

		$attrsFixtureDir = __DIR__ . '/../fixtures/Attributes';

		$config = new SwaggerConfig();
		$config->setScanPaths([$attrsFixtureDir]);

		$generator = new SpecGenerator($config);
		$result = $generator->generate();

		Assert::type('string', $result);
		Assert::true(strlen($result) > 0, 'Result from PHP 8.x attributes fixture must not be empty');
		Assert::contains('"openapi"', $result, 'Result must contain JSON openapi key');
		Assert::notNull(json_decode($result), 'Result must be valid JSON');
		Assert::contains('"Attrs Test"', $result, 'Result must contain title from Attributes fixture');
	}

}

(new SpecGeneratorTest())->run();
