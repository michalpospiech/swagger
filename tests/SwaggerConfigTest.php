<?php declare(strict_types = 1);

require __DIR__ . '/bootstrap.php';

use MichalPospiech\Swagger\SwaggerConfig;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class SwaggerConfigTest extends TestCase
{

	public function testDefaultValues(): void
	{
		$config = new SwaggerConfig();
		Assert::same('API Documentation', $config->getTitle());
		Assert::same('3.0', $config->getVersion());
		Assert::same('json', $config->getOutputFormat());
		Assert::same([], $config->getScanPaths());
		Assert::same([], $config->getExcludePaths());
		Assert::null($config->getCachePath());
		Assert::true($config->isCacheEnabled());
	}

	public function testFluentSettersReturnSelf(): void
	{
		$config = new SwaggerConfig();
		Assert::same($config, $config->setScanPaths([]));
		Assert::same($config, $config->setExcludePaths([]));
		Assert::same($config, $config->setTitle('X'));
		Assert::same($config, $config->setVersion('3.1'));
		Assert::same($config, $config->setOutputFormat('yaml'));
		Assert::same($config, $config->setCachePath('/tmp'));
		Assert::same($config, $config->disableCache());
	}

	public function testFluentChain(): void
	{
		$config = (new SwaggerConfig())
			->setScanPaths(['/src'])
			->setExcludePaths(['/vendor'])
			->setTitle('My API')
			->setVersion('3.1')
			->setOutputFormat('yaml')
			->setCachePath('/tmp/swagger')
			->disableCache();

		Assert::same(['/src'], $config->getScanPaths());
		Assert::same(['/vendor'], $config->getExcludePaths());
		Assert::same('My API', $config->getTitle());
		Assert::same('3.1', $config->getVersion());
		Assert::same('yaml', $config->getOutputFormat());
		Assert::same('/tmp/swagger', $config->getCachePath());
		Assert::false($config->isCacheEnabled());
	}

	public function testUiDefaults(): void
	{
		$config = new SwaggerConfig();
		Assert::true($config->isPersistAuthorization());
		Assert::true($config->isTryItOutEnabled());
		Assert::same('list', $config->getDocExpansion());
		Assert::same([], $config->getUiOptions());
	}

	public function testUiSetters(): void
	{
		$config = new SwaggerConfig();
		Assert::same($config, $config->setPersistAuthorization(false));
		Assert::same($config, $config->setTryItOut(false));
		Assert::same($config, $config->setDocExpansion('none'));
		Assert::same($config, $config->setUiOptions(['filter' => true]));

		Assert::false($config->isPersistAuthorization());
		Assert::false($config->isTryItOutEnabled());
		Assert::same('none', $config->getDocExpansion());
		Assert::same(['filter' => true], $config->getUiOptions());
	}

	public function testCustomCssDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getCustomCss());
	}

	public function testCustomCssSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$css = '.swagger-ui .markdown li { margin-bottom: 0.5em; }';
		Assert::same($config, $config->setCustomCss($css));
		Assert::same($css, $config->getCustomCss());
	}

	public function testCustomCssSetToNull(): void
	{
		$config = new SwaggerConfig();
		$config->setCustomCss('body { color: red; }');
		$config->setCustomCss(null);
		Assert::null($config->getCustomCss());
	}

	public function testSpecUrlsDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getSpecUrls());
	}

	public function testSpecUrlsPrimaryNameDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getSpecUrlsPrimaryName());
	}

	public function testSpecUrlsSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$urls = [
			['url' => 'https://api1.example.com/spec.json', 'name' => 'API v1'],
			['url' => 'https://api2.example.com/spec.json', 'name' => 'API v2'],
		];
		Assert::same($config, $config->setSpecUrls($urls));
		Assert::same($urls, $config->getSpecUrls());
	}

	public function testSpecUrlsPrimaryNameSetterGetter(): void
	{
		$config = new SwaggerConfig();
		Assert::same($config, $config->setSpecUrlsPrimaryName('API v1'));
		Assert::same('API v1', $config->getSpecUrlsPrimaryName());
	}

	public function testSpecUrlsPrimaryNameSetToNull(): void
	{
		$config = new SwaggerConfig();
		$config->setSpecUrlsPrimaryName('API v1');
		$config->setSpecUrlsPrimaryName(null);
		Assert::null($config->getSpecUrlsPrimaryName());
	}

	public function testDocExpansionValues(): void
	{
		$config = new SwaggerConfig();
		foreach (['none', 'list', 'full'] as $value) {
			$config->setDocExpansion($value);
			Assert::same($value, $config->getDocExpansion());
		}
	}

	public function testCustomJsDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getCustomJs());
	}

	public function testCustomJsSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$js = 'window.foo = function() { return 1; };';
		Assert::same($config, $config->setCustomJs($js));
		Assert::same($js, $config->getCustomJs());
	}

	public function testUiPluginsDefaultEmptyArray(): void
	{
		$config = new SwaggerConfig();
		Assert::same([], $config->getUiPlugins());
	}

	public function testUiPluginsSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$plugins = ['MyApp.PluginA', 'MyApp.PluginB'];
		Assert::same($config, $config->setUiPlugins($plugins));
		Assert::same($plugins, $config->getUiPlugins());
	}

	public function testRequestInterceptorDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getRequestInterceptor());
	}

	public function testRequestInterceptorSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$js = 'function(req) { return req; }';
		Assert::same($config, $config->setRequestInterceptor($js));
		Assert::same($js, $config->getRequestInterceptor());
	}

	public function testResponseInterceptorDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getResponseInterceptor());
	}

	public function testResponseInterceptorSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$js = 'function(res) { return res; }';
		Assert::same($config, $config->setResponseInterceptor($js));
		Assert::same($js, $config->getResponseInterceptor());
	}

	public function testOnCompleteDefaultNull(): void
	{
		$config = new SwaggerConfig();
		Assert::null($config->getOnComplete());
	}

	public function testOnCompleteSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$js = 'function() { console.log("ready"); }';
		Assert::same($config, $config->setOnComplete($js));
		Assert::same($js, $config->getOnComplete());
	}

	public function testIdempotencyKeyPluginDefaultFalse(): void
	{
		$config = new SwaggerConfig();
		Assert::false($config->isIdempotencyKeyPluginEnabled());
	}

	public function testIdempotencyKeyPluginSetterGetter(): void
	{
		$config = new SwaggerConfig();
		Assert::same($config, $config->setIdempotencyKeyPluginEnabled(true));
		Assert::true($config->isIdempotencyKeyPluginEnabled());
		$config->setIdempotencyKeyPluginEnabled(false);
		Assert::false($config->isIdempotencyKeyPluginEnabled());
	}

	public function testIdempotencyKeyPluginParamNamesDefault(): void
	{
		$config = new SwaggerConfig();
		Assert::same(['Idempotency-Key'], $config->getIdempotencyKeyPluginParamNames());
	}

	public function testIdempotencyKeyPluginParamNamesSetterGetter(): void
	{
		$config = new SwaggerConfig();
		$names = ['Idempotency-Key', 'X-Idempotency-Key', 'Request-Id'];
		Assert::same($config, $config->setIdempotencyKeyPluginParamNames($names));
		Assert::same($names, $config->getIdempotencyKeyPluginParamNames());
	}

	public function testIdempotencyKeyPluginCaseInsensitiveDefaultFalse(): void
	{
		$config = new SwaggerConfig();
		Assert::false($config->isIdempotencyKeyPluginCaseInsensitive());
	}

	public function testIdempotencyKeyPluginCaseInsensitiveSetterGetter(): void
	{
		$config = new SwaggerConfig();
		Assert::same($config, $config->setIdempotencyKeyPluginCaseInsensitive(true));
		Assert::true($config->isIdempotencyKeyPluginCaseInsensitive());
		$config->setIdempotencyKeyPluginCaseInsensitive(false);
		Assert::false($config->isIdempotencyKeyPluginCaseInsensitive());
	}

}

(new SwaggerConfigTest())->run();
