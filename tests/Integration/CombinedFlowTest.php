<?php declare(strict_types = 1);

require __DIR__ . '/../../vendor/autoload.php';

Tester\Environment::setup();

use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class CombinedFlowTest extends TestCase
{

	public function testCombinedFlow_AnnotationFixtures_SpecGeneratorAndUiRendererTogether(): void
	{
		// MOD-03: SpecGenerator and UiRenderer must work together without StandaloneHandler
		$annotationsFixtureDir = __DIR__ . '/../Fixtures/Annotations';

		$config = (new SwaggerConfig())
			->setScanPaths([$annotationsFixtureDir])
			->disableCache()
			->setTitle('Integration Test');

		$generator = new SpecGenerator($config);
		$spec = $generator->generate();

		Assert::type('string', $spec);
		Assert::true(strlen($spec) > 0, 'Generated spec must not be empty');
		Assert::contains('"openapi"', $spec);
		Assert::notNull(json_decode($spec), 'Generated spec must be valid JSON');

		$renderer = new UiRenderer(new AssetLocator());
		$html = $renderer->render(
			$config,
			'/spec.json',
			'/assets/swagger-ui.css',
			'/assets/swagger-ui-bundle.js',
			'/assets/swagger-ui-standalone-preset.js'
		);

		Assert::type('string', $html);
		Assert::true(strlen($html) > 0, 'Rendered HTML must not be empty');
		Assert::contains('SwaggerUIBundle', $html);
		Assert::contains('spec.json', $html);
		Assert::contains('Integration Test', $html);
	}

	public function testCombinedFlow_AttributeFixtures_SpecGeneratorAndUiRendererTogether(): void
	{
		// MOD-03 + D-03: PHP 8.x native attribute fixtures — skip gracefully on PHP 7.x
		if (PHP_MAJOR_VERSION < 8) {
			\Tester\Environment::skip('PHP 8.x required for native attribute fixtures');
		}

		$attrsFixtureDir = __DIR__ . '/../Fixtures/Attributes';

		$config = (new SwaggerConfig())
			->setScanPaths([$attrsFixtureDir])
			->disableCache()
			->setTitle('Attrs Integration Test');

		$generator = new SpecGenerator($config);
		$spec = $generator->generate();

		Assert::type('string', $spec);
		Assert::true(strlen($spec) > 0, 'Generated spec from attributes must not be empty');
		Assert::contains('"openapi"', $spec);
		Assert::notNull(json_decode($spec), 'Attributes spec must be valid JSON');
		Assert::contains('"Attrs Test"', $spec);

		$renderer = new UiRenderer(new AssetLocator());
		$html = $renderer->render(
			$config,
			'/spec.json',
			'/assets/swagger-ui.css',
			'/assets/swagger-ui-bundle.js',
			'/assets/swagger-ui-standalone-preset.js'
		);

		Assert::type('string', $html);
		Assert::true(strlen($html) > 0, 'Rendered HTML from attributes config must not be empty');
		Assert::contains('SwaggerUIBundle', $html);
	}

	public function testCombinedFlow_NoHandlerImport_SpecGeneratorSourceHasNoHandlerNamespace(): void
	{
		// MOD-03 purity check: SpecGenerator and UiRenderer must not import the Handler namespace
		$specGeneratorSource = file_get_contents(__DIR__ . '/../../src/Spec/SpecGenerator.php');
		Assert::false($specGeneratorSource === false, 'SpecGenerator source file must be readable');

		Assert::notContains(
			'eSportsCZ\\Swagger\\Handler',
			(string) $specGeneratorSource,
			'SpecGenerator must not import any Handler namespace class (MOD-03)'
		);

		$uiRendererSource = file_get_contents(__DIR__ . '/../../src/Ui/UiRenderer.php');
		Assert::false($uiRendererSource === false, 'UiRenderer source file must be readable');

		Assert::notContains(
			'eSportsCZ\\Swagger\\Handler',
			(string) $uiRendererSource,
			'UiRenderer must not import any Handler namespace class (MOD-03)'
		);
	}

}

(new CombinedFlowTest())->run();
