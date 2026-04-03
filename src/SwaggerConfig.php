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

	/** @var string|null */
	private $customCss = null;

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

	public function setCustomCss(?string $css): self
	{
		$this->customCss = $css;

		return $this;
	}

	public function getCustomCss(): ?string
	{
		return $this->customCss;
	}

}
