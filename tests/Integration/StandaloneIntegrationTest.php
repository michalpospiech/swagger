<?php declare(strict_types = 1);

require __DIR__ . '/../../vendor/autoload.php';

Tester\Environment::setup();

use eSportsCZ\Swagger\Handler\StandaloneHandler;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class StandaloneIntegrationTest extends TestCase
{

	/** @var string|null */
	private $originalRequestUri;

	protected function setUp(): void
	{
		$this->originalRequestUri = isset($_SERVER['REQUEST_URI'])
			? $_SERVER['REQUEST_URI']
			: null;
	}

	protected function tearDown(): void
	{
		if ($this->originalRequestUri === null) {
			unset($_SERVER['REQUEST_URI']);
		} else {
			$_SERVER['REQUEST_URI'] = $this->originalRequestUri;
		}
	}

	/**
	 * Build a real StandaloneHandler pointing at the given fixture directory.
	 * SpecGenerator is a real instance (no stub) to test the full E2E path.
	 * Cache is disabled to avoid temp dir side effects.
	 *
	 * @param string $fixtureDir
	 * @return StandaloneHandler
	 */
	private function makeRealHandler(string $fixtureDir): StandaloneHandler
	{
		$config = (new SwaggerConfig())
			->setScanPaths([$fixtureDir])
			->disableCache();

		$generator = new SpecGenerator($config);
		$assetLocator = new AssetLocator();
		$renderer = new UiRenderer($assetLocator);

		return new StandaloneHandler($config, $generator, $renderer, $assetLocator);
	}

	public function testAnnotationFixtures_SpecJsonEndpointReturnsValidOpenApi(): void
	{
		// D-01, QUAL-03: Full annotation path must emit valid JSON with "openapi" key and fixture title
		$fixtureDir = __DIR__ . '/../fixtures/Annotations';
		$handler = $this->makeRealHandler($fixtureDir);

		$_SERVER['REQUEST_URI'] = '/spec.json';

		ob_start();
		$handler->handle();
		$output = (string) ob_get_clean();

		Assert::contains('"openapi"', $output);
		Assert::notNull(json_decode($output), 'Spec JSON endpoint must return valid JSON');
		Assert::contains('"Test API"', $output);
	}

	public function testAnnotationFixtures_UiEndpointReturnsHtmlWithSwaggerBundle(): void
	{
		// D-01, QUAL-03: UI route must emit SwaggerUIBundle and embed spec URL
		$fixtureDir = __DIR__ . '/../fixtures/Annotations';
		$handler = $this->makeRealHandler($fixtureDir);

		$_SERVER['REQUEST_URI'] = '/';

		ob_start();
		$handler->handle();
		$output = (string) ob_get_clean();

		Assert::contains('SwaggerUIBundle', $output);
		Assert::contains('spec.json', $output);
	}

	public function testAnnotationFixtures_YamlEndpointReturnsYaml(): void
	{
		// D-01, QUAL-03: YAML endpoint must emit YAML-style output
		if (!class_exists(\Symfony\Component\Yaml\Yaml::class)) {
			\Tester\Environment::skip('symfony/yaml not installed; skipping YAML output test');
		}

		$fixtureDir = __DIR__ . '/../fixtures/Annotations';

		$config = (new SwaggerConfig())
			->setScanPaths([$fixtureDir])
			->disableCache()
			->setOutputFormat('yaml');

		$generator = new SpecGenerator($config);
		$assetLocator = new AssetLocator();
		$renderer = new UiRenderer($assetLocator);
		$handler = new StandaloneHandler($config, $generator, $renderer, $assetLocator);

		$_SERVER['REQUEST_URI'] = '/spec.yaml';

		ob_start();
		$handler->handle();
		$output = (string) ob_get_clean();

		Assert::contains('openapi:', $output);
		Assert::notContains('"openapi"', $output, 'YAML output must not contain JSON-style keys');
	}

	public function testAttributeFixtures_SpecJsonEndpointReturnsValidOpenApi(): void
	{
		// D-03: PHP 8.x native attribute fixtures — skip gracefully on PHP 7.x
		if (PHP_MAJOR_VERSION < 8) {
			\Tester\Environment::skip('PHP 8.x native attributes require PHP 8.0+; skipping on PHP ' . PHP_VERSION);
		}

		$fixtureDir = __DIR__ . '/../fixtures/Attributes';
		$handler = $this->makeRealHandler($fixtureDir);

		$_SERVER['REQUEST_URI'] = '/spec.json';

		ob_start();
		$handler->handle();
		$output = (string) ob_get_clean();

		Assert::contains('"openapi"', $output);
		Assert::notNull(json_decode($output), 'Attributes spec JSON endpoint must return valid JSON');
		Assert::contains('"Attrs Test"', $output);
	}

	public function testAccessGuard_DeniedSpecGuardBlocks403BeforeSpec(): void
	{
		// D-01: spec guard returning false must emit 403 and NOT emit any spec output
		$fixtureDir = __DIR__ . '/../fixtures/Annotations';
		$handler = $this->makeRealHandler($fixtureDir);
		$handler->setSpecGuard(function () {
			return false;
		});

		$_SERVER['REQUEST_URI'] = '/spec.json';

		ob_start();
		$handler->handle();
		$output = (string) ob_get_clean();

		Assert::contains('403', $output);
		Assert::notContains('"openapi"', $output);
	}

}

(new StandaloneIntegrationTest())->run();
