<?php declare(strict_types = 1);

require __DIR__ . '/../bootstrap.php';

use MichalPospiech\Swagger\Handler\StandaloneHandler;
use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;
use MichalPospiech\Swagger\Ui\AssetLocator;
use MichalPospiech\Swagger\Ui\UiRenderer;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class StandaloneHandlerTest extends TestCase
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
	 * Build a StandaloneHandler with a SpecGenerator stub that returns $specOutput.
	 * UiRenderer and AssetLocator are real instances (both are final classes).
	 *
	 * @param string $requestUri
	 * @param string $specOutput
	 * @return StandaloneHandler
	 */
	private function makeHandler(string $requestUri, string $specOutput = '{"openapi":"3.0.0"}'): StandaloneHandler
	{
		$_SERVER['REQUEST_URI'] = $requestUri;

		$config = new SwaggerConfig();

		// SpecGenerator is not final — subclass with anonymous class to override generate().
		// Pass $specOutput as an extra constructor parameter.
		$generator = new class ($config, null, null, $specOutput) extends SpecGenerator {

			/** @var string */
			private $fixedOutput;

			/**
			 * @param SwaggerConfig $config
			 * @param mixed $adapter
			 * @param mixed $cacheAdapter
			 * @param string $fixedOutput
			 */
			public function __construct(
				SwaggerConfig $config,
				$adapter = null,
				$cacheAdapter = null,
				string $fixedOutput = '{"openapi":"3.0.0"}'
			)
			{
				parent::__construct($config, $adapter, $cacheAdapter);
				$this->fixedOutput = $fixedOutput;
			}

			public function generate(): string
			{
				return $this->fixedOutput;
			}

		};

		$assetLocator = new AssetLocator();
		$renderer = new UiRenderer($assetLocator);

		return new StandaloneHandler($config, $generator, $renderer, $assetLocator);
	}

	public function testUiRouteReturnsHtml(): void
	{
		$handler = $this->makeHandler('/');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('SwaggerUIBundle', $output);
	}

	public function testUiIndexAliasReturnsHtml(): void
	{
		$handler = $this->makeHandler('/index');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('SwaggerUIBundle', $output);
	}

	public function testSpecJsonRouteReturnsJson(): void
	{
		$handler = $this->makeHandler('/spec.json', '{"openapi":"3.0.0"}');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('"openapi"', $output);
	}

	public function testSpecYamlRouteReturnsYaml(): void
	{
		$handler = $this->makeHandler('/spec.yaml', 'openapi: "3.0.0"');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('openapi', $output);
	}

	public function testNoGuardByDefault_UiRouteIsPublic(): void
	{
		// INT-05: no guard set — UI route must serve content, not 403
		$handler = $this->makeHandler('/');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::notContains('403', $output);
		Assert::contains('SwaggerUIBundle', $output);
	}

	public function testNoGuardByDefault_SpecRouteIsPublic(): void
	{
		// INT-05: no guard set — spec route must serve content, not 403
		$handler = $this->makeHandler('/spec.json');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::notContains('403', $output);
		Assert::contains('"openapi"', $output);
	}

	public function testUiGuardDenied_Returns403(): void
	{
		// INT-03: UI guard returning false causes 403 before any HTML
		$handler = $this->makeHandler('/');
		$handler->setUiGuard(function () {
			return false;
		});

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('403', $output);
		Assert::notContains('SwaggerUIBundle', $output);
	}

	public function testSpecGuardDenied_Returns403(): void
	{
		// INT-04: spec guard returning false causes 403 before any spec output
		$handler = $this->makeHandler('/spec.json');
		$handler->setSpecGuard(function () {
			return false;
		});

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('403', $output);
		Assert::notContains('"openapi"', $output);
	}

	public function testUiGuardDoesNotAffectSpecRoute(): void
	{
		// D-02: UI guard and spec guard are independent.
		// A denied UI guard must NOT block the spec route.
		$handler = $this->makeHandler('/spec.json');
		$handler->setUiGuard(function () {
			return false;
		});

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('"openapi"', $output);
		Assert::notContains('403', $output);
	}

	public function testSpecGuardDoesNotAffectUiRoute(): void
	{
		// D-02: spec guard must NOT block UI route
		$handler = $this->makeHandler('/');
		$handler->setSpecGuard(function () {
			return false;
		});

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('SwaggerUIBundle', $output);
		Assert::notContains('403', $output);
	}

	public function testUiGuardAllowed_Returns200Content(): void
	{
		// UI guard returning true must allow content through
		$handler = $this->makeHandler('/');
		$handler->setUiGuard(function () {
			return true;
		});

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('SwaggerUIBundle', $output);
	}

	public function testUnknownRouteReturns404(): void
	{
		$handler = $this->makeHandler('/nonexistent');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		Assert::contains('404', $output);
	}

	public function testAssetRouteServesFile(): void
	{
		// Use a real bundled asset that exists in vendor (swagger-ui.css is always present)
		$handler = $this->makeHandler('/assets/swagger-ui.css');

		ob_start();
		$handler->handle();
		$output = ob_get_clean();

		// Should not be a 404 — the real swagger-ui.css exists in vendor
		Assert::notContains('404 Not Found', $output);
		Assert::true(strlen($output) > 0, 'Asset output must not be empty');
	}

}

(new StandaloneHandlerTest())->run();
