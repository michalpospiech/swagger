<?php declare(strict_types = 1);

/**
 * Standalone Swagger UI + OpenAPI spec serving.
 *
 * Drop this file into your project's public directory (e.g. public/swagger.php)
 * and visit it in the browser.
 *
 * Routes handled by StandaloneHandler:
 *   GET /swagger.php        → Swagger UI HTML page
 *   GET /swagger.php/spec.json  → OpenAPI spec (JSON)
 *   GET /swagger.php/spec.yaml  → OpenAPI spec (YAML)
 *   GET /swagger.php/assets/*   → Bundled Swagger UI assets (JS, CSS, PNG)
 */

require __DIR__ . '/../vendor/autoload.php';

use eSportsCZ\Swagger\Handler\StandaloneHandler;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/../src/Api'])
    ->setTitle('My API')
    ->setCachePath(__DIR__ . '/../temp/swagger');

$generator = new SpecGenerator($config);
$locator   = new AssetLocator();
$renderer  = new UiRenderer($locator);
$handler   = new StandaloneHandler($config, $generator, $renderer, $locator);
$handler->handle();
