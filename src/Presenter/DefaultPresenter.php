<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Presenter;

use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use Nette\Application\Responses\CallbackResponse;
use Nette\Application\Responses\TextResponse;
use Nette\Application\UI\Presenter;
use Nette\Http\IRequest;
use function basename;
use function is_file;
use function readfile;

class DefaultPresenter extends Presenter
{

	/** @var SwaggerConfig */
	private $config;

	/** @var UiRenderer */
	private $renderer;

	/** @var AssetLocator */
	private $assetLocator;

	/** @var SpecGenerator|null */
	private $specGenerator;

	public function __construct(
		SwaggerConfig $config,
		UiRenderer $renderer,
		AssetLocator $assetLocator,
		?SpecGenerator $specGenerator = null
	)
	{
		parent::__construct();
		$this->config = $config;
		$this->renderer = $renderer;
		$this->assetLocator = $assetLocator;
		$this->specGenerator = $specGenerator;
	}

	public function actionUi(): void
	{
		$cssUrl = $this->link(':Swagger:Default:asset', ['file' => 'swagger-ui.css']);
		$jsUrl = $this->link(':Swagger:Default:asset', ['file' => 'swagger-ui-bundle.js']);
		$standaloneJsUrl = $this->link(':Swagger:Default:asset', ['file' => 'swagger-ui-standalone-preset.js']);

		$specUrl = $this->config->getSpecUrl();
		if ($specUrl === null) {
			$specUrl = $this->link(':Swagger:Default:specJson');
		}

		$idempotencyKeyPluginUrl = null;
		if ($this->config->isIdempotencyKeyPluginEnabled()) {
			$idempotencyKeyPluginUrl = $this->link(
				':Swagger:Default:asset',
				['file' => 'idempotency-key-plugin.js']
			);
		}

		$html = $this->renderer->render(
			$this->config,
			$specUrl,
			$cssUrl,
			$jsUrl,
			$standaloneJsUrl,
			$idempotencyKeyPluginUrl
		);

		$this->sendResponse(new TextResponse($html));
	}

	public function actionSpecJson(): void
	{
		$this->sendSpec('application/json; charset=UTF-8');
	}

	public function actionSpecYaml(): void
	{
		$this->sendSpec('application/x-yaml; charset=UTF-8');
	}

	public function actionAsset(): void
	{
		$file = (string) $this->getParameter('file');
		$file = basename($file);

		if ($file === '') {
			$this->error('Asset not found', 404);
		}

		$filePath = $this->assetLocator->getAssetPath($file);

		if (!is_file($filePath)) {
			$this->error('Asset not found', 404);
		}

		$contentType = $this->assetLocator->getContentType($file);

		$this->sendResponse(new CallbackResponse(
			static function (IRequest $httpRequest, $httpResponse) use ($filePath, $contentType): void {
				$httpResponse->setContentType($contentType);
				$httpResponse->setHeader('Cache-Control', 'public, max-age=86400');
				readfile($filePath);
			}
		));
	}

	private function sendSpec(string $contentType): void
	{
		if ($this->specGenerator === null) {
			$specUrl = $this->config->getSpecUrl();
			if ($specUrl !== null) {
				$this->redirectUrl($specUrl);
			}

			$this->error('OpenAPI specification generation is disabled', 404);

			return; // unreachable, but satisfies PHPStan
		}

		$spec = $this->specGenerator->generate();

		$this->sendResponse(new CallbackResponse(
			static function (IRequest $httpRequest, $httpResponse) use ($spec, $contentType): void {
				$httpResponse->setContentType($contentType);
				$httpResponse->setHeader('Cache-Control', 'no-cache, must-revalidate');
				echo $spec;
			}
		));
	}

}
