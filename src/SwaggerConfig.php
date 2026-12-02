<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger;

class SwaggerConfig
{

	/** @var array<string> */
	private array $scanPaths = [];

	/** @var array<string> */
	private array $excludePaths = [];

	private string $title = 'API Documentation';

	private string $version = '3.0';

	private string $outputFormat = 'json';

	private string|null $cachePath = null;

	private bool $cacheEnabled = true;

	private bool $persistAuthorization = true;

	private bool $tryItOutEnabled = true;

	private string $docExpansion = 'list';

	/** @var array<string, mixed> */
	private array $uiOptions = [];

	private bool $openApiEnabled = true;

	private bool $uiEnabled = true;

	private string|null $specUrl = null;

	/** @var array<array{url: string, name: string}>|null */
	private array|null $specUrls = null;

	private string|null $specUrlsPrimaryName = null;

	private string|null $customCss = null;

	private string|null $customJs = null;

	/** @var array<string> */
	private array $uiPlugins = [];

	private string|null $requestInterceptor = null;

	private string|null $responseInterceptor = null;

	private string|null $onComplete = null;

	private bool $idempotencyKeyPluginEnabled = false;

	/** @var array<string> */
	private array $idempotencyKeyPluginParamNames = ['Idempotency-Key'];

	private bool $idempotencyKeyPluginCaseInsensitive = false;

	/**
	 * @param array<string> $paths
	 */
	public function setScanPaths(array $paths): self
	{
		$this->scanPaths = $paths;

		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getScanPaths(): array
	{
		return $this->scanPaths;
	}

	/**
	 * @param array<string> $paths
	 */
	public function setExcludePaths(array $paths): self
	{
		$this->excludePaths = $paths;

		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getExcludePaths(): array
	{
		return $this->excludePaths;
	}

	public function setTitle(string $title): self
	{
		$this->title = $title;

		return $this;
	}

	public function getTitle(): string
	{
		return $this->title;
	}

	public function setVersion(string $version): self
	{
		$this->version = $version;

		return $this;
	}

	public function getVersion(): string
	{
		return $this->version;
	}

	public function setOutputFormat(string $format): self
	{
		$this->outputFormat = $format;

		return $this;
	}

	public function getOutputFormat(): string
	{
		return $this->outputFormat;
	}

	public function setCachePath(string $path): self
	{
		$this->cachePath = $path;

		return $this;
	}

	public function getCachePath(): string|null
	{
		return $this->cachePath;
	}

	public function disableCache(): self
	{
		$this->cacheEnabled = false;

		return $this;
	}

	public function isCacheEnabled(): bool
	{
		return $this->cacheEnabled;
	}

	public function setPersistAuthorization(bool $value): self
	{
		$this->persistAuthorization = $value;

		return $this;
	}

	public function isPersistAuthorization(): bool
	{
		return $this->persistAuthorization;
	}

	public function setTryItOut(bool $value): self
	{
		$this->tryItOutEnabled = $value;

		return $this;
	}

	public function isTryItOutEnabled(): bool
	{
		return $this->tryItOutEnabled;
	}

	public function setDocExpansion(string $value): self
	{
		$this->docExpansion = $value;

		return $this;
	}

	public function getDocExpansion(): string
	{
		return $this->docExpansion;
	}

	/**
	 * @param array<string, mixed> $options
	 */
	public function setUiOptions(array $options): self
	{
		$this->uiOptions = $options;

		return $this;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getUiOptions(): array
	{
		return $this->uiOptions;
	}

	public function setOpenApiEnabled(bool $value): self
	{
		$this->openApiEnabled = $value;

		return $this;
	}

	public function isOpenApiEnabled(): bool
	{
		return $this->openApiEnabled;
	}

	public function setUiEnabled(bool $value): self
	{
		$this->uiEnabled = $value;

		return $this;
	}

	public function isUiEnabled(): bool
	{
		return $this->uiEnabled;
	}

	public function setSpecUrl(string|null $url): self
	{
		$this->specUrl = $url;

		return $this;
	}

	public function getSpecUrl(): string|null
	{
		return $this->specUrl;
	}

	/**
	 * @param array<array{url: string, name: string}> $urls
	 */
	public function setSpecUrls(array $urls): self
	{
		$this->specUrls = $urls;

		return $this;
	}

	/**
	 * @return array<array{url: string, name: string}>|null
	 */
	public function getSpecUrls(): array|null
	{
		return $this->specUrls;
	}

	public function setSpecUrlsPrimaryName(string|null $name): self
	{
		$this->specUrlsPrimaryName = $name;

		return $this;
	}

	public function getSpecUrlsPrimaryName(): string|null
	{
		return $this->specUrlsPrimaryName;
	}

	public function setCustomCss(string|null $css): self
	{
		$this->customCss = $css;

		return $this;
	}

	public function getCustomCss(): string|null
	{
		return $this->customCss;
	}

	public function setCustomJs(string|null $js): self
	{
		$this->customJs = $js;

		return $this;
	}

	public function getCustomJs(): string|null
	{
		return $this->customJs;
	}

	/**
	 * @param array<string> $plugins
	 */
	public function setUiPlugins(array $plugins): self
	{
		$this->uiPlugins = $plugins;

		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getUiPlugins(): array
	{
		return $this->uiPlugins;
	}

	public function setRequestInterceptor(string|null $js): self
	{
		$this->requestInterceptor = $js;

		return $this;
	}

	public function getRequestInterceptor(): string|null
	{
		return $this->requestInterceptor;
	}

	public function setResponseInterceptor(string|null $js): self
	{
		$this->responseInterceptor = $js;

		return $this;
	}

	public function getResponseInterceptor(): string|null
	{
		return $this->responseInterceptor;
	}

	public function setOnComplete(string|null $js): self
	{
		$this->onComplete = $js;

		return $this;
	}

	public function getOnComplete(): string|null
	{
		return $this->onComplete;
	}

	public function setIdempotencyKeyPluginEnabled(bool $value): self
	{
		$this->idempotencyKeyPluginEnabled = $value;

		return $this;
	}

	public function isIdempotencyKeyPluginEnabled(): bool
	{
		return $this->idempotencyKeyPluginEnabled;
	}

	/**
	 * @param array<string> $names
	 */
	public function setIdempotencyKeyPluginParamNames(array $names): self
	{
		$this->idempotencyKeyPluginParamNames = $names;

		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getIdempotencyKeyPluginParamNames(): array
	{
		return $this->idempotencyKeyPluginParamNames;
	}

	public function setIdempotencyKeyPluginCaseInsensitive(bool $value): self
	{
		$this->idempotencyKeyPluginCaseInsensitive = $value;

		return $this;
	}

	public function isIdempotencyKeyPluginCaseInsensitive(): bool
	{
		return $this->idempotencyKeyPluginCaseInsensitive;
	}

}
