<?php declare(strict_types = 1);

require __DIR__ . '/../../tests/bootstrap.php';

use MichalPospiech\Swagger\Ui\AssetLocator;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
class AssetLocatorTest extends TestCase
{

	/** @var AssetLocator */
	private $locator;

	protected function setUp(): void
	{
		$this->locator = new AssetLocator();
	}

	public function testGetDistPathIsString(): void
	{
		Assert::type('string', $this->locator->getDistPath());
		Assert::true(strlen($this->locator->getDistPath()) > 0);
	}

	public function testGetDistPathEndsWithSwaggerUiDist(): void
	{
		$path = $this->locator->getDistPath();
		Assert::true(
			substr($path, -strlen('swagger-api/swagger-ui/dist')) === 'swagger-api/swagger-ui/dist',
			"Expected dist path to end with 'swagger-api/swagger-ui/dist', got: {$path}"
		);
	}

	public function testGetAssetPath(): void
	{
		$path = $this->locator->getAssetPath('swagger-ui.css');
		Assert::true(
			substr($path, -strlen('swagger-api/swagger-ui/dist/swagger-ui.css')) === 'swagger-api/swagger-ui/dist/swagger-ui.css'
		);
	}

	public function testGetContentTypeJs(): void
	{
		Assert::same('application/javascript', $this->locator->getContentType('swagger-ui-bundle.js'));
	}

	public function testGetContentTypeCss(): void
	{
		Assert::same('text/css', $this->locator->getContentType('swagger-ui.css'));
	}

	public function testGetContentTypePng(): void
	{
		Assert::same('image/png', $this->locator->getContentType('favicon-32x32.png'));
	}

	public function testGetContentTypeFallback(): void
	{
		Assert::same('application/octet-stream', $this->locator->getContentType('unknown.xyz'));
	}

}

(new AssetLocatorTest())->run();
