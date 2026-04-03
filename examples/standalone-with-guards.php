<?php declare(strict_types = 1);

/**
 * Standalone Swagger UI with access guards.
 *
 * Demonstrates independent guards for the UI page and spec endpoints.
 * - UI is protected with HTTP Basic Authentication.
 * - Spec endpoint is public (useful for API clients and tooling).
 */

require __DIR__ . '/../vendor/autoload.php';

use eSportsCZ\Swagger\Handler\StandaloneHandler;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/../src/Api'])
    ->setTitle('Internal API')
    ->setCachePath(__DIR__ . '/../temp/swagger');

$generator = new SpecGenerator($config);
$locator   = new AssetLocator();
$renderer  = new UiRenderer($locator);
$handler   = new StandaloneHandler($config, $generator, $renderer, $locator);

// Protect the UI page with HTTP Basic Auth.
// The guard closure receives no arguments and must return bool.
// Returning false triggers a 403 Forbidden response.
$handler->setUiGuard(function () {
    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? '';

    if ($user !== 'admin' || $pass !== 'secret') {
        header('WWW-Authenticate: Basic realm="Swagger UI"');
        return false;
    }

    return true;
});

// Spec endpoint is public - API clients can download the spec without credentials.
// To also protect the spec, uncomment and configure the line below:
// $handler->setSpecGuard(function () {
//     return ($_SERVER['HTTP_X_API_KEY'] ?? '') === getenv('SWAGGER_API_KEY');
// });

$handler->handle();
