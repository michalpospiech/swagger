# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

`michalpospiech/swagger` - a Composer library (fork of `esportscz/swagger` 1.x; the original copyright line in LICENSE must stay) that generates OpenAPI specs from swagger-php annotations/attributes and serves a bundled (offline) Swagger UI. Works standalone (plain PHP) or as a Nette DI extension. Namespace `MichalPospiech\Swagger\` maps to `src/` (PSR-4). README.md is the user-facing reference for every config option.

## Compatibility constraints

- Minimum is **PHP 8.1** (CI tests 8.1-8.4): constructor promotion, native property types, union types and `readonly` are used; nothing from 8.2+ (readonly classes, DNF types, `true`/`null` standalone types). Nullable types are written `X|null`, not `?X`. Every file starts with `<?php declare(strict_types = 1);`.
- `nette/di` 3.1 and 3.2 and `nette/application` 3.1 and 3.2+ must both work (constraints allow them; PHP 8.4 only installs the newer ones); e.g. `error()` is `never` only in newer nette/application, so code relies on explicit `throw` rather than on it for type narrowing.
- Supports `zircote/swagger-php` **4.1+, 5, 6 and 7** (PHP 8 attributes need 4.1+; 6 and 7 need PHP 8.2+, so PHP 8.1 resolves to 5; the static `Generator::scan()` is gone since 6, use `(new Generator())->generate()`; docblock annotations are deprecated since 6.11), `doctrine/annotations` 1 and 2, `symfony/finder` 5-7. CI also runs the tests with `--prefer-lowest` dependencies, so raise a lower bound in `composer.json` when code needs a newer API.
- `nette/di`, `nette/application` and `symfony/yaml` are **optional** (require-dev / suggest). Code touching them must guard with `class_exists()` / `interface_exists()`; e.g. `SwaggerExtension` registers `DefaultPresenter` by class-name string and only when `Nette\Application\UI\Presenter` exists.
- Indent with tabs (`.editorconfig`); coding standard is `orisai/coding-standard` ruleset-8.1 (functions are imported with `use function ...`).

## Commands

No PHP is assumed on the host; the Docker image (`php:8.1-cli`, minimum supported version) is the dev environment. The compose service is named `server`:

```bash
docker-compose up -d
docker-compose exec server composer install
docker-compose exec server composer cache    # creates temp/ (needed by phpstan/phpcs caches)
docker-compose exec server composer check    # phpstan + phpcs + tests
```

Individual checks: `composer check:phpstan` (level 8, `src/` only), `composer check:phpcs` / `check:phpcbf` (`src` and `bin`), `composer check:tests`.

Tests use **Nette Tester** (not PHPUnit). Each test file is a standalone script (`require __DIR__ . '/../bootstrap.php'`, `TestCase` subclass, `(new XTest())->run()` at the end). Run a single file or method (inside the container):

```bash
vendor/bin/tester tests/Spec/SpecGeneratorTest.php
php tests/Spec/SpecGeneratorTest.php --method=testConstructorAcceptsCustomAdapter
```

`check:tests` passes `-C` (use the system php.ini): Tester 2.4, installed by the lowest-deps job, otherwise runs `php -n`, and on CI runners that drops shared extensions such as `tokenizer` (the Docker image has it built in, so this cannot be reproduced locally).

Test classes are annotated `@testCase`, so Tester runs **each test method in its own parallel process**. Any temp file/dir a test creates must be unique per process (`uniqid((string) getmypid() . '_', true)`); plain `uniqid()` collides and one test's `tearDown()` deletes another's files.

CI (`.github/workflows/ci.yml`, pushes and PRs) runs:
- phpstan + tests on PHP 8.1-8.4 with default resolution (swagger-php 5 on 8.1, 7 on 8.2+), plus one job on 8.3 with swagger-php pinned to `^6.0`,
- tests on PHP 8.1 with `--prefer-lowest` dependencies (swagger-php 4.1, nette/di 3.1, nette/application 3.1.4),
- phpcs on 8.4.

The Docker image is PHP 8.1, so locally only swagger-php 4.1/5 can be installed; to reproduce a swagger-php 6/7 issue use e.g. `docker run --rm -v "$PWD":/srv -w /srv php:8.4-cli ...` (install composer + `git unzip` first). Reproduce the lowest-deps job with `composer update --prefer-lowest`.

## Releases

The `version` field in `composer.json` drives tagging: after checks pass on a push to master, CI creates a git tag when it is higher than the latest tag, skips when equal, and **fails when lower**. A release = bump `composer.json` version + move `[Unreleased]` in `CHANGELOG.md` (Keep a Changelog format) to a new version section.

## Architecture

Three independently usable modules share one mutable config object, `SwaggerConfig` (fluent setters, no validation of combinations - that happens in the DI extension):

1. **Spec generation** (`src/Spec/`) - `SpecGenerator::generate()` resolves scan paths (explicit `scanPaths`, else PSR-4 auto-discovery from the host project's `vendor/composer` autoload data), checks the cache, delegates scanning to a `GeneratorAdapterInterface`, and serializes to JSON/YAML. The adapter is auto-selected by feature detection: `Generator::setVersion` exists → `V4GeneratorAdapter`, otherwise `V3GeneratorAdapter` (despite the name, only swagger-php 4.1.x lacks `setVersion`, so OpenAPI 3.0 only). Anything version-specific in swagger-php belongs in these adapters.
2. **Cache** (`src/Cache/`) - `CacheAdapterInterface` with `FileCacheAdapter` (default) and `Psr16CacheAdapter`. Keys come from `CacheKeyCalculator` (mtimes of all `.php` files in scan paths + hash of version/format/excludePaths), so editing sources invalidates automatically; adding a config option that affects output requires adding it to the hash in `SpecGenerator::generate()`.
3. **UI** (`src/Ui/`) - `UiRenderer::render()` builds the full HTML page as a string from config + asset URLs. `AssetLocator` serves files from the package's own `assets/` first, then falls back to `vendor/swagger-api/swagger-ui/dist/` (that is how `assets/idempotency-key-plugin.js` is exposed through the same asset route).

Two integration front-ends wire these together:

- `Handler/StandaloneHandler` - plain-PHP router on `$_SERVER['REQUEST_URI']`: `/` (UI), `/spec.json`, `/spec.yaml`, `/assets/<file>`, with optional independent UI/spec guard callables (403 on false).
- `DI/SwaggerExtension` + `Presenter/DefaultPresenter` - Nette integration. `loadConfiguration()` validates the NEON schema (`openapi.enabled` / `ui.enabled`, `specUrl` vs `specUrls` are mutually exclusive) and maps each key onto a `SwaggerConfig` setter via `addSetup`. `beforeCompile()` swaps the file cache for `Psr16CacheAdapter` when any PSR-16 `CacheInterface` service exists, adds the `Swagger` presenter mapping, and **prepends** routes `{routePrefix}`, `/spec.json`, `/spec.yaml`, `/assets/<file>` to the host router.

When adding a config option, it typically touches: `SwaggerConfig` (getter/setter), `SwaggerExtension` (schema + `addSetup`), `UiRenderer` and/or `SpecGenerator`, the README option docs, `examples/nette-config-full.neon`, and CHANGELOG.

### UI rendering invariants

- `UiRenderer` must keep output **byte-for-byte identical** when new optional features are off (backward compatibility is asserted by tests in `tests/Ui/UiRendererTest.php`).
- Raw-JS options (`customJs`, `uiPlugins`, `requestInterceptor`, `responseInterceptor`, `onComplete`) are emitted unescaped by design; the hooks go into the third `Object.assign(...)` argument so they override JSON `uiOptions`. Other values are JSON-encoded / `htmlspecialchars`-escaped.

## Tests layout

`tests/` mirrors `src/`. `tests/Fixtures/Annotations` and `tests/Fixtures/Attributes` are sample controllers to scan; `tests/DI/Fixtures/*.neon` are container configs for the extension tests; `tests/Integration/` exercises full standalone and combined flows.
