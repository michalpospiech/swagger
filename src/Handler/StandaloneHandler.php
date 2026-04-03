<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Handler;

use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use RuntimeException;
use function basename;
use function header;
use function is_file;
use function parse_url;
use function readfile;
use function rtrim;
use function strlen;
use function strpos;
use function substr;
use const PHP_URL_PATH;

/**
 * Plain-PHP HTTP entry point for Swagger UI, spec endpoints, and bundled assets.
 *
 * Drop this into any PHP project entry file (e.g. swagger.php) - no framework required.
 * Call handle() to route REQUEST_URI and emit the appropriate HTTP response.
 *
 * Routes:
 *   GET /           → Swagger UI HTML page
 *   GET /index      → Swagger UI HTML page (alias)
 *   GET /spec.json  → OpenAPI spec (JSON)
 *   GET /spec.yaml  → OpenAPI spec (YAML)
 *   GET /assets/*   → Bundled Swagger UI static assets (JS, CSS, PNG)
 *   *               → 404 plain text
 *
 * Guards:
 *   setUiGuard(callable)   - closure called with no args; return false to block (403)
 *   setSpecGuard(callable) - same contract, applied to spec routes only
 *   Both default to null (public access, INT-05).
 */
class StandaloneHandler
{

	/** @var SwaggerConfig */
	private $config;

	/** @var SpecGenerator */
	private $generator;

	/** @var UiRenderer */
	private $renderer;

	/** @var AssetLocator */
	private $assetLocator;

	/** @var callable|null */
	private $uiGuard = null;

	/** @var callable|null */
	private $specGuard = null;

	public function __construct(
		SwaggerConfig $config,
		SpecGenerator $generator,
		UiRenderer $renderer,
		AssetLocator $assetLocator
	)
	{
		$this->config = $config;
		$this->generator = $generator;
		$this->renderer = $renderer;
		$this->assetLocator = $assetLocator;
	}

	/**
	 * Set an access guard for the UI HTML route.
	 *
	 * The callable receives no arguments and must return bool.
	 * Returning false causes a 403 response before any HTML is output.
	 * Setting to null (default) makes the UI route publicly accessible.
	 */
	public function setUiGuard(callable $guard): self
	{
		$this->uiGuard = $guard;

		return $this;
	}

	/**
	 * Set an access guard for the spec routes (/spec.json and /spec.yaml).
	 *
	 * The callable receives no arguments and must return bool.
	 * Returning false causes a 403 response before any spec is output.
	 * Setting to null (default) makes the spec routes publicly accessible.
	 * This guard is independent of the UI guard (D-02).
	 */
	public function setSpecGuard(callable $guard): self
	{
		$this->specGuard = $guard;

		return $this;
	}

	/**
	 * Route the current request and emit an HTTP response.
	 *
	 * Reads $_SERVER['REQUEST_URI'], strips the query string, and dispatches
	 * to the appropriate handler. Falls back to '/' when REQUEST_URI is absent.
	 */
	public function handle(): void
	{
		$requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$parsedPath = parse_url($requestUri, PHP_URL_PATH);
		$path = ($parsedPath !== false && $parsedPath !== null) ? (string) $parsedPath : '/';

		if ($path === '') {
			$path = '/';
		}

		// Normalise trailing slash: /foo/ -> /foo (keep bare / intact)
		if ($path !== '/' && substr($path, -1) === '/') {
			$path = rtrim($path, '/');
		}

		if ($path === '/' || $path === '/index') {
			$this->handleUi();
		} elseif ($path === '/spec.json') {
			$this->handleSpec('json');
		} elseif ($path === '/spec.yaml') {
			$this->handleSpec('yaml');
		} elseif (strpos($path, '/assets/') === 0) {
			// Extract filename - basename() strips any directory traversal
			$filename = basename(substr($path, strlen('/assets/')));
			$this->handleAsset($filename);
		} else {
			$this->emit404();
		}
	}

	/**
	 * Serve the Swagger UI HTML page.
	 */
	private function handleUi(): void
	{
		if ($this->uiGuard !== null && ($this->uiGuard)() === false) {
			$this->emit403();

			return;
		}

		$specUrl = $this->config->getSpecUrl() ?? '/spec.json';
		$cssUrl = '/assets/swagger-ui.css';
		$jsUrl = '/assets/swagger-ui-bundle.js';
		$standaloneJsUrl = '/assets/swagger-ui-standalone-preset.js';

		$html = $this->renderer->render(
			$this->config,
			$specUrl,
			$cssUrl,
			$jsUrl,
			$standaloneJsUrl
		);

		header('Content-Type: text/html; charset=UTF-8');
		echo $html;
	}

	/**
	 * Serve the OpenAPI specification.
	 *
	 * @param string $format 'json' or 'yaml'
	 */
	private function handleSpec(string $format): void
	{
		if ($this->specGuard !== null && ($this->specGuard)() === false) {
			$this->emit403();

			return;
		}

		try {
			$spec = $this->generator->generate();
		} catch (RuntimeException $e) {
			header('HTTP/1.1 500 Internal Server Error');
			header('Content-Type: text/plain; charset=UTF-8');
			echo '500 Internal Server Error: ' . $e->getMessage();

			return;
		}

		if ($format === 'yaml') {
			header('Content-Type: application/x-yaml; charset=UTF-8');
		} else {
			header('Content-Type: application/json; charset=UTF-8');
		}

		header('Cache-Control: no-cache, must-revalidate');
		echo $spec;
	}

	/**
	 * Serve a bundled Swagger UI static asset from vendor.
	 *
	 * @param string $filename Basename of the asset file (no directory component)
	 */
	private function handleAsset(string $filename): void
	{
		if ($filename === '') {
			$this->emit404();

			return;
		}

		$filePath = $this->assetLocator->getAssetPath($filename);

		if (!is_file($filePath)) {
			$this->emit404();

			return;
		}

		$contentType = $this->assetLocator->getContentType($filename);
		header('Content-Type: ' . $contentType);
		header('Cache-Control: public, max-age=86400');
		readfile($filePath);
	}

	/**
	 * Emit a 403 Forbidden response.
	 */
	private function emit403(): void
	{
		header('HTTP/1.1 403 Forbidden');
		header('Content-Type: text/plain; charset=UTF-8');
		echo '403 Forbidden';
	}

	/**
	 * Emit a 404 Not Found response.
	 */
	private function emit404(): void
	{
		header('HTTP/1.1 404 Not Found');
		header('Content-Type: text/plain; charset=UTF-8');
		echo '404 Not Found';
	}

}
