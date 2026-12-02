# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

---

## [2.0.1] - 2026-12-02

### Fixed
- CI job with lowest dependencies: `composer check:tests` now runs Nette Tester with `-C` (system php.ini). Tester 2.4 otherwise runs `php -n`, which on CI runners drops the `tokenizer` extension needed by nette/utils and swagger-php

---

## [2.0.0] - 2026-12-02

Fork of `esportscz/swagger` 1.3.0, now maintained independently on GitHub. Apart from newer swagger-php support, no new features compared to 1.3.0.

### Changed
- **BC break:** Composer package renamed from `esportscz/swagger` to `michalpospiech/swagger`
- **BC break:** root namespace renamed from `eSportsCZ\Swagger` to `MichalPospiech\Swagger` - update `use` statements and the extension class in NEON (`swagger: MichalPospiech\Swagger\DI\SwaggerExtension`)
- **BC break:** minimum PHP version raised to 8.1 (`php: ^8.1`); PHP 7.2-8.0 stay supported by `esportscz/swagger` 1.x
- Source code modernised for PHP 8.1 (constructor property promotion, native property types, union types, `readonly` dependencies) and coding standard switched to `orisai/coding-standard` ruleset-8.1
- `nette/di` constraint relaxed from `^3.0.0 <3.2` to `^3.1`, so the Nette integration installs and is tested on PHP 8.4 (nette/di 3.2, nette/application 3.2+)
- `DefaultPresenter` throws `BadRequestException` directly when spec generation is disabled instead of relying on `error()` (static analysis works with both nette/application 3.1 and 3.2+)
- Tests with native attribute fixtures now always run (previously skipped on PHP 7)
- `zircote/swagger-php` constraint changed from `^3.7 || ^4.0` to `^4.1 || ^5.0 || ^6.0 || ^7.0`: no swagger-php 3.7 release exists and 4.0 has no `OpenApi\Attributes`, so the old lower bounds were never installable or working
- `nette/application` minimum (dev and suggest) raised to `^3.1.4`, the first 3.1 release without PHP 8.1 deprecations
- CI moved from Bitbucket Pipelines to GitHub Actions (PHPStan and tests on PHP 8.1-8.4, tests with lowest dependencies on 8.1 and with swagger-php 6 on 8.3, coding standard on 8.4, automatic release tag from the `composer.json` version)
- Docker dev image switched from `php:7.2-cli` to `php:8.1-cli`
- `composer check:tests` now runs the whole `tests/` directory recursively (previously only two directory levels were picked up)

### Added
- Support for `zircote/swagger-php` 5.x, 6.x and 7.x (6.x and 7.x need PHP 8.2+). Docblock annotations still work with 7.x, but swagger-php deprecates them since 6.11 and drops them in 8.0

### Fixed
- `V3GeneratorAdapter` uses the instance API `(new Generator())->generate()` instead of the static `Generator::scan()`, which no longer exists in swagger-php 6+
- README: Docker development command referenced a non-existent `php` service instead of `server`
- Flaky cache tests: temporary directories named with plain `uniqid()` could collide between parallel Tester processes, so one test's `tearDown()` deleted another test's files

### Other
- LICENSE keeps the original eSports.cz, s.r.o. copyright notice and adds the new maintainer

---

## [1.3.0] - 2026-05-11

### Added
- `SwaggerConfig::setCustomJs()` / `getCustomJs()` - optional inline `<script>` block injected into the Swagger UI page `<head>` (raw JS, no escaping)
- `SwaggerConfig::setUiPlugins()` / `getUiPlugins()` - list of raw JS identifiers appended to SwaggerUIBundle `plugins:[...]` (after the default `DownloadUrl`)
- `SwaggerConfig::setRequestInterceptor()` / `getRequestInterceptor()` - raw JS function literal for SwaggerUIBundle `requestInterceptor` hook
- `SwaggerConfig::setResponseInterceptor()` / `getResponseInterceptor()` - raw JS function literal for SwaggerUIBundle `responseInterceptor` hook
- `SwaggerConfig::setOnComplete()` / `getOnComplete()` - raw JS function literal for SwaggerUIBundle `onComplete` hook
- `SwaggerConfig::setIdempotencyKeyPluginEnabled()` / `isIdempotencyKeyPluginEnabled()` - opt-in flag for the bundled Idempotency-Key plugin
- `SwaggerConfig::setIdempotencyKeyPluginParamNames()` / `getIdempotencyKeyPluginParamNames()` - list of parameter / header names the bundled Idempotency-Key plugin targets in the `preFetch` hook and the topbar refresh button (default `['Idempotency-Key']`)
- `SwaggerConfig::setIdempotencyKeyPluginCaseInsensitive()` / `isIdempotencyKeyPluginCaseInsensitive()` - case-insensitive matching for `paramNames` (default `false`)
- `idempotencyKeyPlugin` NEON key now accepts either `bool` (shorthand for `enabled: <bool>` with defaults) or a `{enabled, paramNames, caseInsensitive}` structure
- `UiRenderer` emits an inline `<script>window.SwaggerIdempotencyKeyPluginOptions = {…};</script>` before the plugin script tag whenever the plugin is enabled (carries `paramNames` + `caseInsensitive` as JSON)
- `assets/idempotency-key-plugin.js` now reads `window.SwaggerIdempotencyKeyPluginOptions` and uses it for both the `preFetch` header check (matches any header name in `paramNames`) and the topbar refresh logic (regenerates every Try-it-out parameter whose name matches `paramNames`)
- `customJs`, `uiPlugins`, `requestInterceptor`, `responseInterceptor`, `onComplete`, `idempotencyKeyPlugin` NEON configuration keys in `SwaggerExtension`
- `UiRenderer` emits the three hooks as the **third** argument of `Object.assign(...)` so they override values coming from the JSON config; emitted only when at least one hook is set, otherwise the rendered HTML is byte-for-byte identical to the previous output (backward compat)
- `UiRenderer` renders `<script>` block in `<head>` for `customJs` and appends `uiPlugins` entries to the `plugins:[...]` array as raw JS identifiers
- Bundled `assets/idempotency-key-plugin.js` - Swagger UI plugin with silent `preFetch` auto-gen (fills blank `Idempotency-Key` headers with `crypto.randomUUID()`) and a topbar "🔑 Regenerate Idempotency-Key" button that writes a fresh UUID into every visible Try-it-out parameter named `Idempotency-Key` via the Swagger UI Redux store (`changeParamByIdentity`)
- `AssetLocator::getAssetPath()` now resolves filenames against a local `assets/` directory inside the package first, falling back to the vendor `swagger-api/swagger-ui/dist/` directory - lets the package ship its own static assets through the existing `{routePrefix}/assets/<file>` route
- `DefaultPresenter::actionUi()` injects `<script src="…/assets/idempotency-key-plugin.js">` and a `window.SwaggerIdempotencyKeyPlugin` entry in `plugins:[...]` when `idempotencyKeyPlugin: true`

### Security
- New raw-JS config keys (`customJs`, `uiPlugins`, `requestInterceptor`, `responseInterceptor`, `onComplete`) are emitted verbatim into the rendered Swagger UI HTML - no escaping. They are developer-controlled configuration only; **never pass user-supplied data** into these keys. See "Security note: raw JS in config" in README.

---

## [1.2.0] - 2026-04-05

### Added
- Multiple OpenAPI spec URL support via `SwaggerConfig::setSpecUrls()` / `getSpecUrls()` - configures Swagger UI `urls` dropdown for switching between multiple specifications
- `SwaggerConfig::setSpecUrlsPrimaryName()` / `getSpecUrlsPrimaryName()` - selects which spec is shown first in the dropdown
- `ui.specUrls` NEON list option in `SwaggerExtension` - array of `{url, name}` objects for multiple spec URLs
- `ui.specUrlsPrimaryName` NEON string option in `SwaggerExtension` - default spec name in the dropdown
- Validation: `specUrl` and `specUrls` are mutually exclusive (throws `InvalidStateException` if both are set)
- Validation: `specUrls` accepted as alternative to `specUrl` when `openapi.enabled: false` and `ui.enabled: true`

---

## [1.1.1] - 2026-04-03

### Fixed
- Add `composer.lock` to `.gitignore` - lock files should not be committed in library packages (only in applications)
- `SwaggerExtension` - use string literal instead of `::class` for `Nette\Routing\Route` fallback (PHPStan cannot resolve optional class via `::class`)
- `DefaultPresenter` - remove explicit `IResponse` type-hint from `CallbackResponse` closures (signature mismatch with `Nette\Http\Response` in newer nette/application versions)
- Add `symfony/finder` to `require` - used directly in `V3GeneratorAdapter` and `V4GeneratorAdapter` (was only available as transitive dependency)
- Remove hardcoded `phpVersion` from `phpstan.neon` - PHPStan now infers PHP version from `config.platform.php` in `composer.json` or the runtime PHP version
- `bitbucket-pipelines.yml` - run PHPStan and Tests on both PHP 7.2 and PHP 8.2 in parallel

---

## [1.1.0] - 2026-04-03

### Added
- `SwaggerConfig::setCustomCss()` / `getCustomCss()` - optional inline `<style>` block injected into the Swagger UI page head for custom CSS overrides
- `customCss` NEON configuration key in `SwaggerExtension` (supports multiline strings via `|` syntax)
- `UiRenderer` renders `<style>` block after the Swagger UI CSS `<link>` when `customCss` is set

---

## [1.0.3] - 2026-03-30

### Fixed
- `DefaultPresenter` - fix link action casing from `:Swagger:default:*` to `:Swagger:Default:*` (consistent PascalCase for Nette module presenter links)

---

## [1.0.2] - 2026-03-30

### Fixed
- `UiRenderer` - reset default body margin (`margin: 0`) to prevent browser-default whitespace around Swagger UI
- `SwaggerExtension` - fix route action casing from `Swagger:default:*` to `Swagger:Default:*` (Nette module presenter names require PascalCase; lowercase `default` caused presenter resolution failures)

---

## [1.0.1] - 2026-03-27

### Fixed
- `SpecGenerator::resolvePaths()` no longer merges PSR-4 auto-discovered paths with explicit `scanPaths` - when `scanPaths` are configured, only those paths are used; PSR-4 auto-discovery serves as a fallback when no explicit paths are set (prevents duplicate annotation errors when an auto-discovered path is a parent of an explicit path)
- `SwaggerExtension` cache path default now resolves `tempDir` from DI container parameters instead of relying on `%tempDir%` string expansion, preventing literal `%tempDir%` directories from being created when `cachePath` is not configured

---

## [1.0.0] - 2026-03-27

### Added

#### Nette Integration
- `DefaultPresenter` - auto-registered Nette presenter that handles Swagger UI, spec and asset routes out of the box
- Automatic `Swagger` module mapping in `PresenterFactory` - no manual presenter creation needed
- Swagger routes prepended before application routes (ensures correct matching)
- Modular configuration: `openapi.enabled` and `ui.enabled` boolean options in NEON config
- When `openapi.enabled: false` - SpecGenerator and cache services are not registered (UI-only mode)
- When `ui.enabled: false` - UiRenderer, AssetLocator services and route wiring are skipped (generator-only mode)
- Both modules enabled by default for backward compatibility

#### Configuration
- `ui.specUrl` option - external OpenAPI spec URL for UI-only mode (overrides default `/spec.json`)
- `SwaggerConfig::setSpecUrl()` / `getSpecUrl()` - programmatic spec URL override
- NEON `ui.specUrl` option in `SwaggerExtension` schema
- Validation: throws `InvalidStateException` when `openapi.enabled: false` and `ui.enabled: true` but `ui.specUrl` is not set
- `SwaggerConfig::setOpenApiEnabled()` / `isOpenApiEnabled()` - programmatic module toggle
- `SwaggerConfig::setUiEnabled()` / `isUiEnabled()` - programmatic module toggle

#### Other
- MIT license (eSports.cz, s.r.o.)

---

## [0.1.0] - 2026-03-26

### Added

#### OpenAPI Generation
- OpenAPI 3.0 specification generation from PHP doctrine annotations (PHP 7.2+)
- OpenAPI specification generation from PHP 8.x native attributes
- Optional OpenAPI 3.1 support (via swagger-php v4)
- JSON and YAML output formats (YAML requires `symfony/yaml`)
- Explicit scan path configuration via `SwaggerConfig::setScanPaths()`
- Configurable exclude paths via `SwaggerConfig::setExcludePaths()`
- Auto-discovery of annotated classes from PSR-4 autoload paths in `composer.json`
- Explicit paths and auto-discovered paths are merged and deduplicated
- Automatic version detection: selects V3 or V4 adapter based on installed swagger-php version
- `GeneratorAdapterInterface` for custom adapter injection and testing

#### Cache
- File-based cache for generated specifications (`FileCacheAdapter`)
- Cache keys derived from file modification times (`filemtime`) and config hash
- Automatic cache invalidation when source files or configuration change
- Configurable cache directory via `SwaggerConfig::setCachePath()`
- PSR-16 (SimpleCache) adapter bridge via `Psr16CacheAdapter`
- `CacheAdapterInterface` for custom cache adapter injection
- Option to disable caching entirely via `SwaggerConfig::disableCache()`

#### Swagger UI
- Bundled Swagger UI assets via `swagger-api/swagger-ui` Composer package (offline, no CDN dependency)
- `UiRenderer` renders full Swagger UI HTML page with configurable options
- `AssetLocator` resolves bundled asset paths and content types from vendor directory
- Configurable page title via `SwaggerConfig::setTitle()`
- `persistAuthorization` defaults to `true` - auth tokens survive page reloads
- `tryItOutEnabled` defaults to `true` - live testing on by default
- Configurable `docExpansion` (`none` / `list` / `full`) via `SwaggerConfig::setDocExpansion()`
- Full `SwaggerUIBundle` option passthrough via `SwaggerConfig::setUiOptions()`
- `uiOptions` values override typed setters (highest priority)
- Static asset proxy routes bundled JS, CSS, and PNG files from vendor

#### Standalone Handler
- `StandaloneHandler` - plain-PHP HTTP handler, no framework required
- Automatic routing: UI (`/`, `/index`), spec (`/spec.json`, `/spec.yaml`), assets (`/assets/*`), 404 fallback
- Independent access guards for UI and spec routes (`setUiGuard()`, `setSpecGuard()`)
- Guards are closures returning `bool`; `false` triggers 403 Forbidden
- Public by default - explicit opt-in for protection
- Asset filenames sanitised with `basename()` to prevent directory traversal
- Spec routes served with `Cache-Control: no-cache, must-revalidate`
- Asset routes served with `Cache-Control: public, max-age=86400`

#### Nette Integration
- `SwaggerExtension` - Nette DI `CompilerExtension` for NEON configuration
- Automatic service registration: `SwaggerConfig`, `SpecGenerator`, `AssetLocator`, `UiRenderer`
- Full NEON schema with validation: `scanPaths`, `excludePaths`, `title`, `version`, `outputFormat`, `cachePath`, `cacheEnabled`, `persistAuthorization`, `tryItOut`, `docExpansion`, `uiOptions`, `routePrefix`
- PSR-16 cache auto-discovery: automatically replaces `FileCacheAdapter` with `Psr16CacheAdapter` when a `Psr\SimpleCache\CacheInterface` service is found in the container
- Route wiring via `Nette\Routing\Router` - automatically registers spec and asset routes under configurable `routePrefix` (default: `/swagger`)
- Route wiring silently skipped when no Router service is found in container

#### Quality
- PHP `^7.2 || ^8.0` compatibility throughout the package source
- No native PHP attributes in package source - PHP 7.2 compatible code only
- PHPStan level 8 with `phpVersion: 70200`
- orisai/coding-standard compliance
- nette/tester test suite
- Integration tests with real `SpecGenerator` instances against fixture directories

### Module Independence
- OpenAPI generator usable without Swagger UI (MOD-01)
- Swagger UI usable with an external spec URL without running the local generator (MOD-02)
- Generator + UI combinable without `StandaloneHandler` (MOD-03)

---

[Unreleased]: https://github.com/michalpospiech/swagger/compare/2.0.1...HEAD
[2.0.1]: https://github.com/michalpospiech/swagger/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/michalpospiech/swagger/compare/1.3.0...2.0.0
[1.3.0]: https://bitbucket.org/esportscz/swagger/src/1.3.0
[1.2.0]: https://bitbucket.org/esportscz/swagger/src/1.2.0
[1.1.1]: https://bitbucket.org/esportscz/swagger/src/1.1.1
[1.1.0]: https://bitbucket.org/esportscz/swagger/src/1.1.0
[1.0.1]: https://bitbucket.org/esportscz/swagger/src/1.0.1
[1.0.0]: https://bitbucket.org/esportscz/swagger/src/1.0.0
[0.1.0]: https://bitbucket.org/esportscz/swagger/src/0.1.0
