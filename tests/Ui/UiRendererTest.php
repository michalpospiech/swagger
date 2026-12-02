<?php declare(strict_types = 1);

require __DIR__ . '/../../tests/bootstrap.php';

use MichalPospiech\Swagger\SwaggerConfig;
use MichalPospiech\Swagger\Ui\AssetLocator;
use MichalPospiech\Swagger\Ui\UiRenderer;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class UiRendererTest extends TestCase
{

	/** @var UiRenderer */
	private $renderer;

	/** @var SwaggerConfig */
	private $config;

	protected function setUp(): void
	{
		$this->renderer = new UiRenderer(new AssetLocator());
		$this->config = new SwaggerConfig();
	}

	public function testRenderReturnsString(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/assets/swagger-ui.css', '/assets/swagger-ui-bundle.js', '/assets/swagger-ui-standalone-preset.js');
		Assert::type('string', $html);
		Assert::true(strlen($html) > 0);
	}

	public function testRenderContainsDoctype(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('<!DOCTYPE html>', $html);
	}

	public function testRenderTitleFromConfig(): void
	{
		$this->config->setTitle('My Custom API');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('<title>My Custom API</title>', $html);
	}

	public function testRenderTitleEscapesHtml(): void
	{
		$this->config->setTitle('<script>alert(1)</script>');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('<script>alert(1)</script>', $html);
		Assert::contains('&lt;script&gt;', $html);
	}

	public function testRenderNoCdnUrls(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('cdn.jsdelivr.net', $html);
		Assert::notContains('unpkg.com', $html);
		Assert::notContains('cdnjs.cloudflare.com', $html);
	}

	public function testRenderIncludesCssUrl(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/my/custom.css', '/b.js', '/s.js');
		Assert::contains('/my/custom.css', $html);
	}

	public function testRenderIncludesJsUrl(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/my/bundle.js', '/s.js');
		Assert::contains('/my/bundle.js', $html);
	}

	public function testRenderIncludesStandaloneJsUrl(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/my/standalone.js');
		Assert::contains('/my/standalone.js', $html);
	}

	public function testRenderContainsSwaggerUiBundleInit(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('SwaggerUIBundle(', $html);
	}

	public function testRenderContainsSpecUrl(): void
	{
		$html = $this->renderer->render($this->config, '/my-api/openapi.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('/my-api/openapi.json', $html);
	}

	public function testRenderDefaultPersistAuthorization(): void
	{
		// default is true (D-08)
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"persistAuthorization":true', str_replace(' ', '', $html));
	}

	public function testRenderDefaultTryItOutEnabled(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"tryItOutEnabled":true', str_replace(' ', '', $html));
	}

	public function testRenderDocExpansion(): void
	{
		$this->config->setDocExpansion('none');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"docExpansion":"none"', str_replace(' ', '', $html));
	}

	public function testUiOptionsOverrideTypedSetters(): void
	{
		// D-09: uiOptions win over typed setters
		$this->config->setPersistAuthorization(true);
		$this->config->setUiOptions(['persistAuthorization' => false]);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		// After override, false must appear; true must not appear for persistAuthorization
		Assert::contains('"persistAuthorization":false', str_replace(' ', '', $html));
	}

	public function testRenderContainsCustomCssWhenSet(): void
	{
		$css = '.swagger-ui .markdown li { margin-bottom: 0.5em; }';
		$this->config->setCustomCss($css);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('<style>' . $css . '</style>', $html);
	}

	public function testRenderNoStyleTagWhenCustomCssNull(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('<style>', $html);
	}

	public function testRenderNoStyleTagWhenCustomCssEmpty(): void
	{
		$this->config->setCustomCss('');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('<style>', $html);
	}

	public function testRenderWithSpecUrlsContainsUrlsArray(): void
	{
		$this->config->setSpecUrls([
			['url' => 'https://api1.example.com/spec.json', 'name' => 'API v1'],
			['url' => 'https://api2.example.com/spec.json', 'name' => 'API v2'],
		]);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"urls":', $html);
		Assert::contains('https://api1.example.com/spec.json', $html);
		Assert::contains('https://api2.example.com/spec.json', $html);
		// The top-level config should not have a standalone "url" key (only inside urls array objects)
		$configJson = str_replace(' ', '', $html);
		Assert::notContains('"url":"/api/spec.json"', $configJson);
	}

	public function testRenderWithSpecUrlsContainsPrimaryName(): void
	{
		$this->config->setSpecUrls([
			['url' => 'https://api1.example.com/spec.json', 'name' => 'API v1'],
			['url' => 'https://api2.example.com/spec.json', 'name' => 'API v2'],
		]);
		$this->config->setSpecUrlsPrimaryName('API v1');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"urls.primaryName": "API v1"', $html);
	}

	public function testRenderWithSpecUrlsNoPrimaryName(): void
	{
		$this->config->setSpecUrls([
			['url' => 'https://api1.example.com/spec.json', 'name' => 'API v1'],
		]);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('urls.primaryName', $html);
	}

	public function testRenderWithoutSpecUrlsFallsBackToSingleUrl(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('"url":', $html);
		Assert::notContains('"urls":', $html);
	}

	public function testRenderWorksWithoutSpecGenerator(): void
	{
		// MOD-02: no SpecGenerator needed
		$renderer = new UiRenderer(new AssetLocator());
		$config = new SwaggerConfig();
		$html = $renderer->render($config, 'https://external.example.com/openapi.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('https://external.example.com/openapi.json', $html);
	}

	public function testRenderContainsCustomJsScriptWhenSet(): void
	{
		$js = 'window.foo = function() { return 1; };';
		$this->config->setCustomJs($js);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('<script>' . $js . '</script>', $html);
	}

	public function testRenderNoCustomJsScriptWhenNull(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		// no inline <script>...</script> block other than the SwaggerUIBundle init script
		Assert::notContains('<script>window', $html);
	}

	public function testRenderNoCustomJsScriptWhenEmpty(): void
	{
		$this->config->setCustomJs('');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('<script></script>', $html);
	}

	public function testRenderContainsUiPluginsInPluginsArray(): void
	{
		$this->config->setUiPlugins(['MyApp.PluginA', 'MyApp.PluginB']);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('SwaggerUIBundle.plugins.DownloadUrl', $html);
		Assert::contains('MyApp.PluginA', $html);
		Assert::contains('MyApp.PluginB', $html);
	}

	public function testRenderDefaultPluginsArrayBackwardCompat(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		// no extras → plugins: [ SwaggerUIBundle.plugins.DownloadUrl ]
		Assert::contains("plugins: [\n          SwaggerUIBundle.plugins.DownloadUrl\n        ]", $html);
	}

	public function testRenderContainsRequestInterceptorInThirdArg(): void
	{
		$js = 'function(req) { return req; }';
		$this->config->setRequestInterceptor($js);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('requestInterceptor: ' . $js, $html);
	}

	public function testRenderContainsResponseInterceptorInThirdArg(): void
	{
		$js = 'function(res) { return res; }';
		$this->config->setResponseInterceptor($js);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('responseInterceptor: ' . $js, $html);
	}

	public function testRenderContainsOnCompleteInThirdArg(): void
	{
		$js = 'function() { console.log("ready"); }';
		$this->config->setOnComplete($js);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('onComplete: ' . $js, $html);
	}

	public function testRenderNoThirdArgWhenNoHooks(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		// SwaggerUIBundle init must end with `}, {configJson}));` — no extra `, {` for hooks
		Assert::notContains('requestInterceptor:', $html);
		Assert::notContains('responseInterceptor:', $html);
		Assert::notContains('onComplete:', $html);
	}

	public function testRenderIdempotencyPluginScriptAndEntryWhenEnabled(): void
	{
		$this->config->setIdempotencyKeyPluginEnabled(true);
		$html = $this->renderer->render(
			$this->config,
			'/api/spec.json',
			'/c.css',
			'/b.js',
			'/s.js',
			'/swagger/assets/idempotency-key-plugin.js'
		);
		Assert::contains('<script src="/swagger/assets/idempotency-key-plugin.js"', $html);
		Assert::contains('window.SwaggerIdempotencyKeyPlugin', $html);
	}

	public function testRenderNoIdempotencyPluginScriptWhenNoUrl(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('idempotency-key-plugin.js', $html);
		Assert::notContains('window.SwaggerIdempotencyKeyPlugin', $html);
	}

	public function testRenderAllHooksTogether(): void
	{
		$this->config->setRequestInterceptor('function(r){return r;}');
		$this->config->setResponseInterceptor('function(r){return r;}');
		$this->config->setOnComplete('function(){}');
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::contains('requestInterceptor:', $html);
		Assert::contains('responseInterceptor:', $html);
		Assert::contains('onComplete:', $html);
	}

	public function testRenderIdempotencyOptionsScriptWhenEnabled(): void
	{
		$this->config->setIdempotencyKeyPluginEnabled(true);
		$html = $this->renderer->render(
			$this->config,
			'/api/spec.json',
			'/c.css',
			'/b.js',
			'/s.js',
			'/swagger/assets/idempotency-key-plugin.js'
		);
		Assert::contains('window.SwaggerIdempotencyKeyPluginOptions = ', $html);
		Assert::contains('"paramNames":["Idempotency-Key"]', $html);
		Assert::contains('"caseInsensitive":false', $html);
	}

	public function testRenderIdempotencyOptionsContainsCustomParamNames(): void
	{
		$this->config->setIdempotencyKeyPluginEnabled(true);
		$this->config->setIdempotencyKeyPluginParamNames(['Idempotency-Key', 'X-Idempotency-Key']);
		$this->config->setIdempotencyKeyPluginCaseInsensitive(true);
		$html = $this->renderer->render(
			$this->config,
			'/api/spec.json',
			'/c.css',
			'/b.js',
			'/s.js',
			'/swagger/assets/idempotency-key-plugin.js'
		);
		Assert::contains('"paramNames":["Idempotency-Key","X-Idempotency-Key"]', $html);
		Assert::contains('"caseInsensitive":true', $html);
	}

	public function testRenderNoIdempotencyOptionsWhenDisabled(): void
	{
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('window.SwaggerIdempotencyKeyPluginOptions', $html);
	}

	public function testRenderNoIdempotencyOptionsWhenPluginEnabledButNoUrl(): void
	{
		// edge case: enabled but no URL passed - options should not be emitted (no plugin to consume them)
		$this->config->setIdempotencyKeyPluginEnabled(true);
		$html = $this->renderer->render($this->config, '/api/spec.json', '/c.css', '/b.js', '/s.js');
		Assert::notContains('window.SwaggerIdempotencyKeyPluginOptions', $html);
	}

}

(new UiRendererTest())->run();
