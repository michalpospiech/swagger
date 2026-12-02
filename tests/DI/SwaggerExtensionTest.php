<?php declare(strict_types = 1);

require __DIR__ . '/../../vendor/autoload.php';

Tester\Environment::setup();

use MichalPospiech\Swagger\Cache\FileCacheAdapter;
use MichalPospiech\Swagger\Cache\Psr16CacheAdapter;
use MichalPospiech\Swagger\DI\SwaggerExtension;
use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;
use MichalPospiech\Swagger\Ui\AssetLocator;
use MichalPospiech\Swagger\Ui\UiRenderer;
use Nette\DI\Compiler;
use Nette\DI\ContainerLoader;
use Nette\DI\Definitions\Statement;
use Nette\Application\Routers\Route;
use Nette\Application\Routers\RouteList;
use Psr\SimpleCache\CacheInterface;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class SwaggerExtensionTest extends TestCase
{

	/**
	 * Build a real Nette DI container compiled with SwaggerExtension and the given NEON config.
	 *
	 * Uses ContainerLoader with autoRefresh=true so the container is always recompiled
	 * from the current source during tests (prevents stale compiled-container issues).
	 *
	 * @param string $neonConfig Raw NEON configuration string
	 * @return \Nette\DI\Container
	 */
	private function buildContainer(string $neonConfig): \Nette\DI\Container
	{
		$loader = new ContainerLoader(sys_get_temp_dir() . '/swagger-di-tests', true);
		$class = $loader->load(
			function (Compiler $compiler) use ($neonConfig): void {
				$compiler->addExtension('swagger', new SwaggerExtension());
				$compiler->addConfig(\Nette\Neon\Neon::decode($neonConfig));
			},
			md5($neonConfig)
		);

		return new $class();
	}

	public function testServicesRegistered(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::type(SwaggerConfig::class, $container->getByType(SwaggerConfig::class));
		Assert::type(SpecGenerator::class, $container->getByType(SpecGenerator::class));
		Assert::type(UiRenderer::class, $container->getByType(UiRenderer::class));
		Assert::type(AssetLocator::class, $container->getByType(AssetLocator::class));
	}

	public function testConfigValuesApplied(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    title: 'My API'
    cacheEnabled: false
";
		$container = $this->buildContainer($neonConfig);
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same(['/tmp/test-src'], $config->getScanPaths());
		Assert::same('My API', $config->getTitle());
		Assert::false($config->isCacheEnabled());
	}

	public function testDefaultCacheIsFileCacheAdapter(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    cacheEnabled: true
    cachePath: /tmp/swagger-test-cache
";
		$container = $this->buildContainer($neonConfig);
		/** @var SpecGenerator $generator */
		$generator = $container->getByType(SpecGenerator::class);

		Assert::type(FileCacheAdapter::class, $generator->getCacheAdapter());
	}

	public function testPsr16AutoDiscovery(): void
	{
		// NEON does not interpret PHP-style escape sequences in unquoted strings.
		// Use single backslash in the NEON content — in a PHP double-quoted string,
		// each \\ produces one literal backslash in the string (correct NEON namespace separator).
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    cacheEnabled: true
    cachePath: /tmp/swagger-psr16-test
services:
    - class: MichalPospiech\\Swagger\\Tests\\DI\\Fixtures\\FakePsr16Cache
";
		// Build container with a custom closure that also loads the fixture class.
		// ContainerLoader compiles in-process but requires the class to be defined
		// before the DI Compiler resolves service types. Requiring the file inside
		// the closure ensures it is loaded before compilation resolves class names.
		$fixtureFile = __DIR__ . '/Fixtures/FakePsr16Cache.php';
		$loader = new ContainerLoader(sys_get_temp_dir() . '/swagger-di-tests', true);
		$class = $loader->load(
			function (Compiler $compiler) use ($neonConfig, $fixtureFile): void {
				require_once $fixtureFile;
				$compiler->addExtension('swagger', new SwaggerExtension());
				$compiler->addConfig(\Nette\Neon\Neon::decode($neonConfig));
			},
			md5($neonConfig)
		);
		$container = new $class();

		/** @var SpecGenerator $generator */
		$generator = $container->getByType(SpecGenerator::class);

		Assert::type(Psr16CacheAdapter::class, $generator->getCacheAdapter());
	}

	public function testOpenApiOnlyMode(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger-openapi-only.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::type(SwaggerConfig::class, $container->getByType(SwaggerConfig::class));
		Assert::type(SpecGenerator::class, $container->getByType(SpecGenerator::class));
		Assert::count(0, $container->findByType(UiRenderer::class));
		Assert::count(0, $container->findByType(AssetLocator::class));
	}

	public function testUiOnlyMode(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger-ui-only.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::type(SwaggerConfig::class, $container->getByType(SwaggerConfig::class));
		Assert::type(UiRenderer::class, $container->getByType(UiRenderer::class));
		Assert::type(AssetLocator::class, $container->getByType(AssetLocator::class));
		Assert::count(0, $container->findByType(SpecGenerator::class));
	}

	public function testDefaultBothEnabled(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::type(SwaggerConfig::class, $container->getByType(SwaggerConfig::class));
		Assert::type(SpecGenerator::class, $container->getByType(SpecGenerator::class));
		Assert::type(UiRenderer::class, $container->getByType(UiRenderer::class));
		Assert::type(AssetLocator::class, $container->getByType(AssetLocator::class));
	}

	public function testSpecUrlAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    ui:
        specUrl: 'https://api.example.com/openapi.json'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('https://api.example.com/openapi.json', $config->getSpecUrl());
	}

	public function testUiOnlyWithoutSpecUrlThrows(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    openapi:
        enabled: false
    ui:
        enabled: true
";
		Assert::exception(function () use ($neonConfig): void {
			$this->buildContainer($neonConfig);
		}, \Nette\InvalidStateException::class, 'swagger.ui.specUrl or swagger.ui.specUrls must be set when openapi.enabled is false and ui.enabled is true.%a%');
	}

	public function testSpecUrlNullByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::null($config->getSpecUrl());
	}

	public function testOpenApiDisabledSkipsPsr16(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    cacheEnabled: false
    openapi:
        enabled: false
    ui:
        specUrl: 'https://external.example.com/openapi.json'
services:
    - class: MichalPospiech\\Swagger\\Tests\\DI\\Fixtures\\FakePsr16Cache
";
		$fixtureFile = __DIR__ . '/Fixtures/FakePsr16Cache.php';
		$loader = new ContainerLoader(sys_get_temp_dir() . '/swagger-di-tests', true);
		$class = $loader->load(
			function (Compiler $compiler) use ($neonConfig, $fixtureFile): void {
				require_once $fixtureFile;
				$compiler->addExtension('swagger', new SwaggerExtension());
				$compiler->addConfig(\Nette\Neon\Neon::decode($neonConfig));
			},
			md5($neonConfig)
		);
		$container = new $class();

		// No crash, and no Psr16CacheAdapter service present (cache service not registered when openapi disabled)
		Assert::count(0, $container->findByType(Psr16CacheAdapter::class));
		Assert::count(0, $container->findByType(SpecGenerator::class));
	}

	public function testPresenterRegisteredWhenUiEnabled(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::count(1, $container->findByType('MichalPospiech\Swagger\Presenter\DefaultPresenter'));
	}

	public function testSwaggerRoutesPrependedBeforeAppRoutes(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    routePrefix: /swagger
";
		// Build container with a router that has an existing app route
		$loader = new ContainerLoader(sys_get_temp_dir() . '/swagger-di-tests', true);
		$class = $loader->load(
			function (Compiler $compiler) use ($neonConfig): void {
				$builder = $compiler->getContainerBuilder();
				$builder->addDefinition('router')
					->setFactory(RouteList::class)
					->addSetup('addRoute', ['/app/<presenter>/<action>']);
				$compiler->addExtension('swagger', new SwaggerExtension());
				$compiler->addConfig(\Nette\Neon\Neon::decode($neonConfig));
			},
			md5($neonConfig . '-router-test')
		);
		$container = new $class();

		/** @var RouteList $router */
		$router = $container->getByType(RouteList::class);
		$routers = $router->getRouters();

		// Swagger routes must be prepended (before the app route)
		Assert::true(count($routers) >= 5, 'Expected at least 5 routes (4 swagger + 1 app)');

		// First 4 routes should be swagger routes, last should be the app route
		$masks = [];
		foreach ($routers as $route) {
			if ($route instanceof Route) {
				$masks[] = $route->getMask();
			}
		}

		Assert::same('/swagger', $masks[0]);
		Assert::same('/swagger/spec.json', $masks[1]);
		Assert::same('/swagger/spec.yaml', $masks[2]);
		Assert::same('/swagger/assets/<file>', $masks[3]);
		Assert::same('/app/<presenter>/<action>', $masks[4]);
	}

	public function testCustomCssAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    customCss: '.swagger-ui .markdown li { margin-bottom: 0.5em; }'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('.swagger-ui .markdown li { margin-bottom: 0.5em; }', $config->getCustomCss());
	}

	public function testCustomCssNullByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::null($config->getCustomCss());
	}

	public function testSpecUrlsAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    ui:
        specUrls:
            - url: 'https://api1.example.com/openapi.json'
              name: 'API v1'
            - url: 'https://api2.example.com/openapi.json'
              name: 'API v2'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same([
			['url' => 'https://api1.example.com/openapi.json', 'name' => 'API v1'],
			['url' => 'https://api2.example.com/openapi.json', 'name' => 'API v2'],
		], $config->getSpecUrls());
	}

	public function testSpecUrlsPrimaryNameAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    ui:
        specUrls:
            - url: 'https://api1.example.com/openapi.json'
              name: 'API v1'
        specUrlsPrimaryName: 'API v1'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('API v1', $config->getSpecUrlsPrimaryName());
	}

	public function testSpecUrlAndSpecUrlsMutuallyExclusive(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    ui:
        specUrl: 'https://api.example.com/openapi.json'
        specUrls:
            - url: 'https://api1.example.com/openapi.json'
              name: 'API v1'
";
		Assert::exception(function () use ($neonConfig): void {
			$this->buildContainer($neonConfig);
		}, \Nette\InvalidStateException::class, 'swagger.ui.specUrl and swagger.ui.specUrls are mutually exclusive.%a%');
	}

	public function testUiOnlyWithSpecUrlsValid(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger-ui-only-multi.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::type(SwaggerConfig::class, $container->getByType(SwaggerConfig::class));
		Assert::type(UiRenderer::class, $container->getByType(UiRenderer::class));
		Assert::count(0, $container->findByType(SpecGenerator::class));

		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);
		Assert::count(2, $config->getSpecUrls());
		Assert::same('API v1', $config->getSpecUrlsPrimaryName());
	}

	public function testSpecUrlsNullByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::null($config->getSpecUrls());
		Assert::null($config->getSpecUrlsPrimaryName());
	}

	public function testPresenterNotRegisteredWhenUiDisabled(): void
	{
		$neonConfig = (string) file_get_contents(__DIR__ . '/Fixtures/swagger-openapi-only.neon');
		$container = $this->buildContainer($neonConfig);

		Assert::count(0, $container->findByType('MichalPospiech\Swagger\Presenter\DefaultPresenter'));
	}

	public function testCustomJsAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    customJs: 'window.foo = 1;'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('window.foo = 1;', $config->getCustomJs());
	}

	public function testCustomJsNullByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::null($config->getCustomJs());
	}

	public function testUiPluginsAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    uiPlugins:
        - MyApp.PluginA
        - MyApp.PluginB
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same(['MyApp.PluginA', 'MyApp.PluginB'], $config->getUiPlugins());
	}

	public function testUiPluginsEmptyByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same([], $config->getUiPlugins());
	}

	public function testRequestInterceptorAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    requestInterceptor: 'function(req) { return req; }'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('function(req) { return req; }', $config->getRequestInterceptor());
	}

	public function testResponseInterceptorAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    responseInterceptor: 'function(res) { return res; }'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('function(res) { return res; }', $config->getResponseInterceptor());
	}

	public function testOnCompleteAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    onComplete: 'function() { console.log(1); }'
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::same('function() { console.log(1); }', $config->getOnComplete());
	}

	public function testIdempotencyKeyPluginBoolFormAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    idempotencyKeyPlugin: true
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::true($config->isIdempotencyKeyPluginEnabled());
		// bool shorthand keeps defaults
		Assert::same(['Idempotency-Key'], $config->getIdempotencyKeyPluginParamNames());
		Assert::false($config->isIdempotencyKeyPluginCaseInsensitive());
	}

	public function testIdempotencyKeyPluginDisabledByDefault(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::false($config->isIdempotencyKeyPluginEnabled());
	}

	public function testIdempotencyKeyPluginStructFormAppliedToConfig(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    idempotencyKeyPlugin:
        enabled: true
        paramNames:
            - 'Idempotency-Key'
            - 'X-Idempotency-Key'
        caseInsensitive: true
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::true($config->isIdempotencyKeyPluginEnabled());
		Assert::same(['Idempotency-Key', 'X-Idempotency-Key'], $config->getIdempotencyKeyPluginParamNames());
		Assert::true($config->isIdempotencyKeyPluginCaseInsensitive());
	}

	public function testIdempotencyKeyPluginStructDisabled(): void
	{
		$neonConfig = "
swagger:
    scanPaths:
        - /tmp/test-src
    idempotencyKeyPlugin:
        enabled: false
        paramNames:
            - 'X-Idempotency-Key'
        caseInsensitive: true
";
		$container = $this->buildContainer($neonConfig);
		/** @var SwaggerConfig $config */
		$config = $container->getByType(SwaggerConfig::class);

		Assert::false($config->isIdempotencyKeyPluginEnabled());
	}

}

(new SwaggerExtensionTest)->run();
