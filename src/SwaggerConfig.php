<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger;

class SwaggerConfig
{

	/** @var array<string> */
	private $scanPaths = [];

	/** @var array<string> */
	private $excludePaths = [];

	/** @var string */
	private $title = 'API Documentation';

	/** @var string */
	private $version = '3.0';

	/** @var string */
	private $outputFormat = 'json';

	/** @var string|null */
	private $cachePath = null;

	/** @var bool */
	private $cacheEnabled = true;

	/** @var bool */
	private $persistAuthorization = true;

	/** @var bool */
	private $tryItOutEnabled = true;

	/** @var string */
	private $docExpansion = 'list';

	/** @var array<string, mixed> */
	private $uiOptions = [];

	/** @var bool */
	private $openApiEnabled = true;

	/** @var bool */
	private $uiEnabled = true;

	/** @var string|null */
	private $specUrl = null;

	/** @var array<array{url: string, name: string}>|null */
	private $specUrls = null;

	/** @var string|null */
	private $specUrlsPrimaryName = null;

	/** @var string|null */
	private $customCss = null;

	/** @var string|null */
	private $customJs = null;

	/** @var array<string> */
	private $uiPlugins = [];

	/** @var string|null */
	private $requestInterceptor = null;

	/** @var string|null */
	private $responseInterceptor = null;

	/** @var string|null */
	private $onComplete = null;

	/** @var bool */
	private $idempotencyKeyPluginEnabled = false;

	/** @var array<string> */
	private $idempotencyKeyPluginParamNames = ['Idempotency-Key'];

	/** @var bool */
	private $idempotencyKeyPluginCaseInsensitive = false;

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

	public function getCachePath(): ?string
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

	public function setSpecUrl(?string $url): self
	{
		$this->specUrl = $url;

		return $this;
	}

	public function getSpecUrl(): ?string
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
	public function getSpecUrls(): ?array
	{
		return $this->specUrls;
	}

	public function setSpecUrlsPrimaryName(?string $name): self
	{
		$this->specUrlsPrimaryName = $name;

		return $this;
	}

	public function getSpecUrlsPrimaryName(): ?string
	{
		return $this->specUrlsPrimaryName;
	}

	public function setCustomCss(?string $css): self
	{
		$this->customCss = $css;

		return $this;
	}

	public function getCustomCss(): ?string
	{
		return $this->customCss;
	}

	public function setCustomJs(?string $js): self
	{
		$this->customJs = $js;

		return $this;
	}

	public function getCustomJs(): ?string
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

	public function setRequestInterceptor(?string $js): self
	{
		$this->requestInterceptor = $js;

		return $this;
	}

	public function getRequestInterceptor(): ?string
	{
		return $this->requestInterceptor;
	}

	public function setResponseInterceptor(?string $js): self
	{
		$this->responseInterceptor = $js;

		return $this;
	}

	public function getResponseInterceptor(): ?string
	{
		return $this->responseInterceptor;
	}

	public function setOnComplete(?string $js): self
	{
		$this->onComplete = $js;

		return $this;
	}

	public function getOnComplete(): ?string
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
