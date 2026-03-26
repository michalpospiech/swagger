# esportscz/swagger

Internal Composer package for standardised OpenAPI specification generation and Swagger UI across company PHP projects. Provides a unified interface for generating OpenAPI documentation from annotations/attributes and displaying an interactive Swagger UI.

The package is modular — you can use only the OpenAPI generator, only the Swagger UI, or both together.

## Features

- OpenAPI 3.0 specification generation from PHP doctrine annotations (PHP 7.2+) and native attributes (PHP 8.x)
- JSON and YAML output formats
- Bundled Swagger UI assets (offline-capable, no CDN dependency)
- Automatic cache with filemtime-based invalidation
- PSR-16 (SimpleCache) cache adapter support
- Standalone plain-PHP handler — no framework required
- Nette DI extension with NEON configuration
- Independent access guards for UI and spec routes
- Fully configurable Swagger UI options

## Requirements

- PHP `^7.2 || ^8.0`
- Composer

**Optional:**
- `symfony/yaml` — required for YAML output format
- `nette/di ^3.0` — required for Nette DI extension
- `nette/application ^3.1` — required for Nette route wiring

## Installation

```bash
composer require esportscz/swagger
```

For YAML output support:

```bash
composer require symfony/yaml
```

## Quick Start

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use eSportsCZ\Swagger\Handler\StandaloneHandler;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/src/Api'])
    ->setTitle('My API');

$generator  = new SpecGenerator($config);
$locator    = new AssetLocator();
$renderer   = new UiRenderer($locator);
$handler    = new StandaloneHandler($config, $generator, $renderer, $locator);
$handler->handle();
```

## Standalone Usage

Drop a `swagger.php` file into your project's public directory:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use eSportsCZ\Swagger\Handler\StandaloneHandler;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/../src/Api'])
    ->setTitle('My API')
    ->setCachePath(__DIR__ . '/../temp/swagger');

$generator  = new SpecGenerator($config);
$locator    = new AssetLocator();
$renderer   = new UiRenderer($locator);
$handler    = new StandaloneHandler($config, $generator, $renderer, $locator);
$handler->handle();
```

### Routing

`StandaloneHandler::handle()` reads `$_SERVER['REQUEST_URI']` and dispatches to the appropriate response:

| Path | Response |
|------|----------|
| `/` or `/index` | Swagger UI HTML page |
| `/spec.json` | OpenAPI spec (JSON) |
| `/spec.yaml` | OpenAPI spec (YAML) |
| `/assets/*` | Bundled Swagger UI static assets (JS, CSS, PNG) |
| Any other path | 404 plain text |

### Access Guards

Protect the UI or the spec endpoint independently:

```php
$handler = new StandaloneHandler($config, $generator, $renderer, $locator);

// Protect UI with HTTP Basic Auth
$handler->setUiGuard(function () {
    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? '';
    return $user === 'admin' && $pass === 'secret';
});

// Keep spec endpoint public (e.g. for API clients)
// $handler->setSpecGuard(function () { return isApiClient(); });

$handler->handle();
```

Both guards default to `null`, which means **public access by default**. A guard returning `false` triggers a 403 Forbidden response.

## Configuration Reference

All configuration is done via `SwaggerConfig`, a fluent builder:

```php
$config = (new SwaggerConfig())
    ->setScanPaths([...])
    ->setTitle('My API');
```

### `setScanPaths(array $paths): self`

Directories to scan for OpenAPI annotations/attributes.

- **Default:** `[]`
- **Note:** When empty, auto-discovery reads PSR-4 namespaces from `composer.json`. Explicit paths and auto-discovered paths are merged and deduplicated.

```php
$config->setScanPaths([
    __DIR__ . '/src/Api',
    __DIR__ . '/src/Controller',
]);
```

### `setExcludePaths(array $paths): self`

Directories to exclude from scanning (applied after path resolution).

- **Default:** `[]`

```php
$config->setExcludePaths([
    __DIR__ . '/src/Api/Internal',
]);
```

### `setTitle(string $title): self`

Page title shown in the browser tab and Swagger UI header.

- **Default:** `'API Documentation'`

```php
$config->setTitle('My Application API');
```

### `setVersion(string $version): self`

OpenAPI specification version to generate.

- **Default:** `'3.0'`
- **Accepted values:** `'3.0'` or `'3.1'` (3.1 requires swagger-php v4)

```php
$config->setVersion('3.1');
```

### `setOutputFormat(string $format): self`

Serialisation format for the generated spec.

- **Default:** `'json'`
- **Accepted values:** `'json'` or `'yaml'`
- **Note:** `'yaml'` requires `symfony/yaml` installed.

```php
$config->setOutputFormat('yaml');
```

### `setCachePath(string $path): self`

Directory where generated specs are stored by `FileCacheAdapter`.

- **Default:** `null` (falls back to `sys_get_temp_dir() . '/swagger-cache'`)

```php
$config->setCachePath(__DIR__ . '/temp/swagger');
```

### `disableCache(): self`

Disable caching entirely. The spec is regenerated on every request.

- **Default cache state:** enabled

```php
$config->disableCache();
```

### `setPersistAuthorization(bool $value): self`

When `true`, Swagger UI persists authorization tokens across page reloads.

- **Default:** `true`

```php
$config->setPersistAuthorization(false);
```

### `setTryItOut(bool $value): self`

When `true`, the "Try it out" button is enabled in Swagger UI by default.

- **Default:** `true`

```php
$config->setTryItOut(false);
```

### `setDocExpansion(string $value): self`

Controls the initial expansion state of operations and tags.

- **Default:** `'list'`
- **Accepted values:** `'none'` | `'list'` | `'full'`

```php
$config->setDocExpansion('none'); // collapse everything on load
```

### `setUiOptions(array $options): self`

Pass arbitrary `SwaggerUIBundle` options as a key-value array. These are merged on top of the typed setters, so `uiOptions` values take precedence.

- **Default:** `[]`

```php
$config->setUiOptions([
    'filter'      => true,
    'deepLinking' => true,
    'maxDisplayedTags' => 5,
]);
```

### `setOpenApiEnabled(bool $value): self`

Enable or disable the OpenAPI generation module. When disabled, `SpecGenerator` and the cache service are not registered in Nette DI.

- **Default:** `true`

```php
$config->setOpenApiEnabled(false); // UI-only mode
```

### `setUiEnabled(bool $value): self`

Enable or disable the Swagger UI module. When disabled, `UiRenderer` and `AssetLocator` are not registered in Nette DI and route wiring is skipped.

- **Default:** `true`

```php
$config->setUiEnabled(false); // generator-only mode
```

## Nette Integration

Requires `nette/di ^3.0` (install it with `composer require nette/di`).

Register the extension in your `config.neon`:

```neon
extensions:
    swagger: eSportsCZ\Swagger\DI\SwaggerExtension

swagger:
    scanPaths:
        - %appDir%/Api
    title: My API
```

### Full NEON Configuration

```neon
extensions:
    swagger: eSportsCZ\Swagger\DI\SwaggerExtension

swagger:
    scanPaths:
        - %appDir%/Api
        - %appDir%/Controllers
    excludePaths:
        - %appDir%/Api/Internal
    title: My Application API
    version: '3.0'
    outputFormat: json
    cachePath: %tempDir%/swagger
    cacheEnabled: true
    persistAuthorization: true
    tryItOut: true
    docExpansion: list
    uiOptions:
        filter: true
        deepLinking: true
    routePrefix: /swagger
    openapi:
        enabled: true
    ui:
        enabled: true
```

### NEON Configuration Reference

| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `scanPaths` | `string[]` | required | Directories to scan for annotations |
| `excludePaths` | `string[]` | `[]` | Directories to exclude |
| `title` | `string` | `'API Documentation'` | Page title |
| `version` | `string` | `'3.0'` | OpenAPI version |
| `outputFormat` | `json\|yaml` | `json` | Output format |
| `cachePath` | `string\|null` | `null` | Cache directory path |
| `cacheEnabled` | `bool` | `true` | Enable/disable caching |
| `persistAuthorization` | `bool` | `true` | Persist auth tokens |
| `tryItOut` | `bool` | `true` | Enable Try It Out |
| `docExpansion` | `none\|list\|full` | `list` | Initial expansion state |
| `uiOptions` | `array` | `[]` | Extra SwaggerUIBundle options |
| `routePrefix` | `string` | `'/swagger'` | Route prefix for Nette router |
| `openapi.enabled` | `bool` | `true` | Enable OpenAPI spec generation (SpecGenerator + cache) |
| `ui.enabled` | `bool` | `true` | Enable Swagger UI (UiRenderer + AssetLocator + routes) |

### PSR-16 Cache Auto-Discovery

When a `Psr\SimpleCache\CacheInterface` service exists in the DI container (registered by your application), `SwaggerExtension` automatically replaces the default `FileCacheAdapter` with `Psr16CacheAdapter` wrapping your PSR-16 instance.

No configuration is needed — the swap happens transparently in `beforeCompile()`.

### Modular Configuration

Disable modules you don't need:

```neon
# Generator only — no UI services or routes
swagger:
    scanPaths:
        - %appDir%/Api
    ui:
        enabled: false
```

```neon
# UI only — point at an external spec, no local generator
swagger:
    scanPaths: []
    openapi:
        enabled: false
```

### Route Wiring

When `Nette\Routing\Router` is found in the DI container, the extension automatically registers routes under `routePrefix`:

| Route | Action |
|-------|--------|
| `{routePrefix}` | `Swagger:default:ui` |
| `{routePrefix}/spec.json` | `Swagger:default:specJson` |
| `{routePrefix}/spec.yaml` | `Swagger:default:specYaml` |
| `{routePrefix}/assets/<file>` | `Swagger:default:asset` |

If no `Router` service is found, route wiring is silently skipped.

## OpenAPI Annotations

### PHP 7.x — Doctrine Annotations

```php
<?php

use OpenApi\Annotations as OA;

/**
 * @OA\Get(
 *   path="/users",
 *   summary="List all users",
 *   @OA\Response(response=200, description="Success")
 * )
 */
class UserController
{
    // ...
}
```

### PHP 8.x — Native Attributes

```php
<?php

use OpenApi\Attributes as OA;

class UserController
{
    #[OA\Get(path: '/users', summary: 'List all users')]
    #[OA\Response(response: 200, description: 'Success')]
    public function index(): void
    {
        // ...
    }
}
```

Full annotation reference: [zircote/swagger-php documentation](https://zircote.github.io/swagger-php/)

## Access Guards

### Standalone

Guards are closures that receive no arguments and return `bool`. They are set independently on the handler:

```php
$handler->setUiGuard(function () {
    // Check HTTP Basic Auth
    return ($_SERVER['PHP_AUTH_USER'] ?? '') === 'admin'
        && ($_SERVER['PHP_AUTH_PW'] ?? '') === 'secret';
});

$handler->setSpecGuard(function () {
    // Only allow requests with a specific header
    return ($_SERVER['HTTP_X_API_KEY'] ?? '') === getenv('SWAGGER_API_KEY');
});
```

Both guards are independent. You can protect only the UI while keeping the spec public (useful when API clients need to download the spec).

### Guard Return Values

| Return value | Result |
|-------------|--------|
| `true` | Access granted — response is served |
| `false` | Access denied — 403 Forbidden response |

### No Guard (default)

Omitting `setUiGuard()` or `setSpecGuard()` leaves the route publicly accessible. This is intentional — opt-in protection rather than accidental lockout.

## Cache

### Default File Cache

When `cacheEnabled` is `true` (default) and `setCachePath()` is configured, specs are stored as files in the specified directory:

```php
$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/src/Api'])
    ->setCachePath(__DIR__ . '/temp/swagger');
```

If `setCachePath()` is not called, files are stored in `sys_get_temp_dir() . '/swagger-cache'`.

### Cache Invalidation

Cache keys are derived from:
- File modification times (`filemtime`) of all scanned source files
- Configuration hash (version, output format, exclude paths)

The cache is automatically invalidated when any source file changes or config changes.

### PSR-16 Adapter

Inject any PSR-16 compatible cache (Redis, Memcached, APCu, etc.):

```php
use eSportsCZ\Swagger\Cache\Psr16CacheAdapter;

$psr16Cache = new YourApp\RedisCache(); // implements Psr\SimpleCache\CacheInterface
$cacheAdapter = new Psr16CacheAdapter($psr16Cache);

$generator = new SpecGenerator($config, null, $cacheAdapter);
```

### Disabling Cache

```php
$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/src/Api'])
    ->disableCache();
```

## Module Independence

The package is split into three independent modules that can be used separately:

### MOD-01: OpenAPI Generator Only (no UI)

Use `SpecGenerator` without any UI components:

```php
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Spec\SpecGenerator;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/src/Api'])
    ->setOutputFormat('json');

$generator = new SpecGenerator($config);
$json = $generator->generate();

header('Content-Type: application/json');
echo $json;
```

Use case: Expose the spec for external tooling (Postman, code generation) without hosting a UI.

### MOD-02: Swagger UI Only (external spec URL)

Use `UiRenderer` with an external spec URL — no local generator needed:

```php
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;
use eSportsCZ\Swagger\SwaggerConfig;

$config = (new SwaggerConfig())->setTitle('External API Docs');
$locator = new AssetLocator();
$renderer = new UiRenderer($locator);

$html = $renderer->render(
    $config,
    'https://api.example.com/spec.json', // external spec URL
    '/assets/swagger-ui.css',
    '/assets/swagger-ui-bundle.js',
    '/assets/swagger-ui-standalone-preset.js'
);

header('Content-Type: text/html; charset=UTF-8');
echo $html;
```

Use case: Host a UI pointing at a spec generated elsewhere.

### MOD-03: Generator + UI Without Handler

Wire `SpecGenerator` and `UiRenderer` without `StandaloneHandler` (e.g. in a framework controller):

```php
use eSportsCZ\Swagger\SwaggerConfig;
use eSportsCZ\Swagger\Spec\SpecGenerator;
use eSportsCZ\Swagger\Ui\AssetLocator;
use eSportsCZ\Swagger\Ui\UiRenderer;

$config    = (new SwaggerConfig())->setScanPaths([__DIR__ . '/src/Api']);
$generator = new SpecGenerator($config);
$locator   = new AssetLocator();
$renderer  = new UiRenderer($locator);

// In your router/controller:
if ($request->getPath() === '/api/spec.json') {
    return new JsonResponse($generator->generate());
}

if ($request->getPath() === '/api/docs') {
    $html = $renderer->render($config, '/api/spec.json', ...);
    return new HtmlResponse($html);
}
```

## Examples

See the `examples/` directory for ready-to-use example files:

| File | Description |
|------|-------------|
| `examples/standalone.php` | Minimal standalone setup |
| `examples/standalone-with-guards.php` | Standalone with UI access guard |
| `examples/nette-config.neon` | Minimal Nette NEON configuration |
| `examples/nette-config-full.neon` | Full Nette NEON configuration with all options |
| `examples/generator-only.php` | OpenAPI generation without UI (MOD-01) |
| `examples/custom-cache.php` | PSR-16 cache adapter injection |

## Development

### Docker setup

```bash
docker-compose up -d
docker-compose exec php bash
```

### Running tests

```bash
composer check:tests
```

### Running static analysis

```bash
composer check:phpstan
```

### Running coding standard

```bash
composer check:phpcs
```

To auto-fix coding standard violations:

```bash
composer check:phpcbf
```

### All checks

```bash
composer check
```
