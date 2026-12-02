<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\DI;

use MichalPospiech\Swagger\Cache\FileCacheAdapter;
use MichalPospiech\Swagger\Cache\Psr16CacheAdapter;
use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;
use MichalPospiech\Swagger\Ui\AssetLocator;
use MichalPospiech\Swagger\Ui\UiRenderer;
use Nette\Application\IPresenterFactory;
use Nette\Application\Routers\Route;
use Nette\Application\UI\Presenter;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use Nette\InvalidStateException;
use Nette\Routing\Router;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Psr\SimpleCache\CacheInterface;
use stdClass;
use function assert;
use function class_exists;
use function count;
use function interface_exists;
use function is_bool;
use function key;
use function reset;
use function sys_get_temp_dir;

/**
 * Nette DI CompilerExtension that registers all swagger package services from a minimal NEON stanza.
 */
class SwaggerExtension extends CompilerExtension
{

	public function getConfigSchema(): Schema
	{
		return Expect::structure([
			'scanPaths' => Expect::listOf('string'),
			'excludePaths' => Expect::listOf('string')->default([]),
			'title' => Expect::string()->default('API Documentation'),
			'version' => Expect::string()->default('3.0'),
			'outputFormat' => Expect::anyOf('json', 'yaml')->default('json'),
			'cachePath' => Expect::string()->nullable()->default(null),
			'cacheEnabled' => Expect::bool()->default(true),
			'persistAuthorization' => Expect::bool()->default(true),
			'tryItOut' => Expect::bool()->default(true),
			'docExpansion' => Expect::anyOf('none', 'list', 'full')->default('list'),
			'uiOptions' => Expect::array()->default([]),
			'customCss' => Expect::string()->nullable()->default(null),
			'customJs' => Expect::string()->nullable()->default(null),
			'uiPlugins' => Expect::listOf('string')->default([]),
			'requestInterceptor' => Expect::string()->nullable()->default(null),
			'responseInterceptor' => Expect::string()->nullable()->default(null),
			'onComplete' => Expect::string()->nullable()->default(null),
			'idempotencyKeyPlugin' => Expect::anyOf(
				Expect::bool(),
				Expect::structure([
					'enabled' => Expect::bool()->default(true),
					'paramNames' => Expect::listOf('string')->default(['Idempotency-Key'])->mergeDefaults(false),
					'caseInsensitive' => Expect::bool()->default(false),
				]),
			)->default(false),
			'routePrefix' => Expect::string()->default('/swagger'),
			'openapi' => Expect::structure([
				'enabled' => Expect::bool()->default(true),
			]),
			'ui' => Expect::structure([
				'enabled' => Expect::bool()->default(true),
				'specUrl' => Expect::string()->nullable()->default(null),
				'specUrls' => Expect::listOf(
					Expect::structure([
						'url' => Expect::string()->required(),
						'name' => Expect::string()->required(),
					]),
				)->nullable()->default(null),
				'specUrlsPrimaryName' => Expect::string()->nullable()->default(null),
			]),
		]);
	}

	public function loadConfiguration(): void
	{
		$builder = $this->getContainerBuilder();
		$config = $this->config;
		assert($config instanceof stdClass);

		$hasSpecUrl = $config->ui->specUrl !== null;
		$hasSpecUrls = $config->ui->specUrls !== null && count($config->ui->specUrls) > 0;

		if ($hasSpecUrl && $hasSpecUrls) {
			throw new InvalidStateException(
				'swagger.ui.specUrl and swagger.ui.specUrls are mutually exclusive. '
				. 'Use specUrl for a single spec or specUrls for multiple specs.',
			);
		}

		if (!$config->openapi->enabled && $config->ui->enabled && !$hasSpecUrl && !$hasSpecUrls) {
			throw new InvalidStateException(
				'swagger.ui.specUrl or swagger.ui.specUrls must be set when openapi.enabled is false and ui.enabled is true. '
				. 'The UI needs a spec URL to display.',
			);
		}

		// Register SwaggerConfig service with all setter calls
		$configDef = $builder->addDefinition($this->prefix('config'))
			->setFactory(SwaggerConfig::class)
			->addSetup('setScanPaths', [$config->scanPaths])
			->addSetup('setTitle', [$config->title])
			->addSetup('setVersion', [$config->version])
			->addSetup('setOutputFormat', [$config->outputFormat])
			->addSetup('setDocExpansion', [$config->docExpansion])
			->addSetup('setPersistAuthorization', [$config->persistAuthorization])
			->addSetup('setTryItOut', [$config->tryItOut])
			->addSetup('setUiOptions', [$config->uiOptions])
			->addSetup('setOpenApiEnabled', [$config->openapi->enabled])
			->addSetup('setUiEnabled', [$config->ui->enabled]);

		if (!empty($config->excludePaths)) {
			$configDef->addSetup('setExcludePaths', [$config->excludePaths]);
		}

		if ($config->cachePath !== null) {
			$configDef->addSetup('setCachePath', [$config->cachePath]);
		}

		if ($config->customCss !== null) {
			$configDef->addSetup('setCustomCss', [$config->customCss]);
		}

		if ($config->customJs !== null) {
			$configDef->addSetup('setCustomJs', [$config->customJs]);
		}

		if (count($config->uiPlugins) > 0) {
			$configDef->addSetup('setUiPlugins', [$config->uiPlugins]);
		}

		if ($config->requestInterceptor !== null) {
			$configDef->addSetup('setRequestInterceptor', [$config->requestInterceptor]);
		}

		if ($config->responseInterceptor !== null) {
			$configDef->addSetup('setResponseInterceptor', [$config->responseInterceptor]);
		}

		if ($config->onComplete !== null) {
			$configDef->addSetup('setOnComplete', [$config->onComplete]);
		}

		$ikp = $config->idempotencyKeyPlugin;

		if (is_bool($ikp)) {
			$ikpEnabled = $ikp;
			$ikpParamNames = ['Idempotency-Key'];
			$ikpCaseInsensitive = false;
		} else {
			$ikpEnabled = (bool) $ikp->enabled;
			$ikpParamNames = $ikp->paramNames;
			$ikpCaseInsensitive = (bool) $ikp->caseInsensitive;
		}

		if ($ikpEnabled) {
			$configDef->addSetup('setIdempotencyKeyPluginEnabled', [true]);
		}

		if ($ikpParamNames !== ['Idempotency-Key']) {
			$configDef->addSetup('setIdempotencyKeyPluginParamNames', [$ikpParamNames]);
		}

		if ($ikpCaseInsensitive) {
			$configDef->addSetup('setIdempotencyKeyPluginCaseInsensitive', [true]);
		}

		if ($config->ui->specUrl !== null) {
			$configDef->addSetup('setSpecUrl', [$config->ui->specUrl]);
		}

		if ($config->ui->specUrls !== null && count($config->ui->specUrls) > 0) {
			$urls = [];

			foreach ($config->ui->specUrls as $entry) {
				$urls[] = ['url' => $entry->url, 'name' => $entry->name];
			}

			$configDef->addSetup('setSpecUrls', [$urls]);
		}

		if ($config->ui->specUrlsPrimaryName !== null) {
			$configDef->addSetup('setSpecUrlsPrimaryName', [$config->ui->specUrlsPrimaryName]);
		}

		if (!$config->cacheEnabled) {
			$configDef->addSetup('disableCache');
		}

		if ($config->openapi->enabled) {
			// Register FileCacheAdapter as default cache service (may be replaced in beforeCompile)
			$tempDir = $builder->parameters['tempDir'] ?? sys_get_temp_dir();
			$cachePath = $config->cachePath ?? $tempDir . '/swagger';
			$builder->addDefinition($this->prefix('cache'))
				->setFactory(FileCacheAdapter::class, [$cachePath]);

			// Register SpecGenerator (autowired)
			$builder->addDefinition($this->prefix('specGenerator'))
				->setFactory(SpecGenerator::class);
		}

		if ($config->ui->enabled) {
			$builder->addDefinition($this->prefix('assetLocator'))
				->setFactory(AssetLocator::class);

			$builder->addDefinition($this->prefix('uiRenderer'))
				->setFactory(UiRenderer::class);

			// Register presenter when nette/application is available
			if (class_exists(Presenter::class)) {
				$builder->addDefinition($this->prefix('presenter'))
					->setFactory('MichalPospiech\Swagger\Presenter\DefaultPresenter');
			}
		}
	}

	public function beforeCompile(): void
	{
		$builder = $this->getContainerBuilder();
		$config = $this->config;
		assert($config instanceof stdClass);

		// PSR-16 auto-discovery: only relevant when OpenAPI module is enabled.
		// If a PSR-16 CacheInterface service exists, replace the default FileCacheAdapter
		// with Psr16CacheAdapter wrapping it.
		// Use in-place setFactory() to avoid stale autowiring references.
		if ($config->openapi->enabled) {
			$psrServices = $builder->findByType(CacheInterface::class);

			if (count($psrServices) > 0) {
				reset($psrServices);
				$psrServiceName = key($psrServices);

				$cacheDef = $builder->getDefinition($this->prefix('cache'));
				assert($cacheDef instanceof ServiceDefinition);
				$cacheDef->setFactory(Psr16CacheAdapter::class, ['@' . $psrServiceName])
					->setType(Psr16CacheAdapter::class);
			}
		}

		// Presenter mapping and route wiring: only relevant when UI module is enabled.
		if ($config->ui->enabled) {
			// Register Swagger module mapping in PresenterFactory
			if (interface_exists(IPresenterFactory::class)) {
				$pfDefs = $builder->findByType(IPresenterFactory::class);

				if (count($pfDefs) > 0) {
					reset($pfDefs);
					$pfDef = $builder->getDefinition(key($pfDefs));
					assert($pfDef instanceof ServiceDefinition);
					$pfDef->addSetup('setMapping', [['Swagger' => 'MichalPospiech\Swagger\Presenter\*Presenter']]);
				}
			}

			// Inject routes into the host application's router if present.
			$routerDefs = $builder->findByType(Router::class);

			if (count($routerDefs) > 0) {
				reset($routerDefs);
				$routerDefName = key($routerDefs);
				$prefix = $config->routePrefix;

				$routerDef = $builder->getDefinition($routerDefName);
				assert($routerDef instanceof ServiceDefinition);
				// Prepend routes so they match before application routes
				$routeClass = class_exists(Route::class)
					? Route::class
					: \Nette\Routing\Route::class;
				$routerDef->addSetup(
					'prepend',
					[new Statement($routeClass, [$prefix . '/assets/<file>', 'Swagger:Default:asset'])],
				)
					->addSetup(
						'prepend',
						[new Statement($routeClass, [$prefix . '/spec.yaml', 'Swagger:Default:specYaml'])],
					)
					->addSetup(
						'prepend',
						[new Statement($routeClass, [$prefix . '/spec.json', 'Swagger:Default:specJson'])],
					)
					->addSetup('prepend', [new Statement($routeClass, [$prefix, 'Swagger:Default:ui'])]);
			}
		}
	}

}
