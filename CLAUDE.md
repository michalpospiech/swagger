<!-- GSD:project-start source:PROJECT.md -->
## Project

**esportscz/swagger**

Interní Composer balíček pro standardizaci OpenAPI specifikace a Swagger UI napříč firemními projekty. Poskytuje jednotné rozhraní pro generování OpenAPI dokumentace z anotací a zobrazení interaktivního Swagger UI. Balíček je modulární — vývojář může použít jen OpenAPI generování, jen Swagger UI, nebo obojí.

**Core Value:** Vývojář přidá balíček do libovolného firemního PHP projektu (7.2–8.4, čisté PHP i Nette) a během minut má funkční API dokumentaci s interaktivním UI, aniž by musel řešit infrastrukturu kolem.

### Constraints

- **PHP verze**: ^7.2 || ^8.0 — musí fungovat na všech firemních projektech
- **Žádné nativní PHP atributy v kódu balíčku**: Kód samotného balíčku musí být kompatibilní s PHP 7.2 (atributy jen v uživatelském kódu přes swagger-php)
- **Žádná CDN závislost**: Swagger UI assety musí být bundled, produkční servery nemusí mít přístup na CDN
- **Konzistence s interními balíčky**: Dodržet namespace `eSportsCZ\Swagger\`, coding standard orisai, tester nette/tester, phpstan
- **Nesmí omezovat vývojáře**: Balíček definuje rozhraní a rozumné defaults, ale vše musí jít přetížit konfigurací
<!-- GSD:project-end -->

<!-- GSD:stack-start source:research/STACK.md -->
## Technology Stack

## Recommended Stack
### Core: OpenAPI Generation
| Technology | Version | Purpose | Why |
|------------|---------|---------|-----|
| `zircote/swagger-php` | `^4.0` | Parse PHPDoc annotations and PHP 8.x attributes, emit OpenAPI 3.x spec | Only version line that supports `php: >=7.2` and simultaneously supports both PHPDoc annotations (for PHP 7.x users) and PHP 8 attributes (for modern users). Version 3.x is also PHP 7.2 compatible but OpenAPI 3.1 support is incomplete there. Version 5.x and 6.x require PHP 8.2+ — incompatible with our constraint. |
| `doctrine/annotations` | `^2.0` | Required for PHPDoc annotation parsing on PHP 7.x | The `^2.0` release is the last major version, declared feature-complete. It explicitly requires `php: ^7.2 \|\| ^8.0` — an exact match for our constraint. As of swagger-php 4.8 this is an optional/suggested dependency, not auto-installed; we must declare it explicitly in our `require` so PHP 7.x users get annotations support out of the box. |
| `symfony/yaml` | `^4.4 \|\| ^5.4 \|\| ^6.4 \|\| ^7.0` | YAML serialisation for spec output | symfony/yaml 4.4 (LTS) requires PHP ^7.1.3; 5.4 requires PHP >=7.2.5. Both are compatible. Widening the constraint to also allow 5.x–7.x avoids forcing a single Symfony version on host projects. swagger-php 4.x already declares `symfony/yaml: >=3.3` so this aligns naturally. Do NOT pin to a single Symfony major. |
| `symfony/finder` | `^4.4 \|\| ^5.4 \|\| ^6.4 \|\| ^7.0` | Filesystem traversal for auto-discovery of annotated classes | Same rationale as symfony/yaml: wide constraint, PHP 7.2 compatible from 4.4 onward. swagger-php 4.x requires `>=2.2`. |
### Cache Layer
| Technology | Version | Purpose | Why |
|------------|---------|---------|-----|
| `psr/simple-cache` | `^1.0` | PSR-16 cache interface for optional adapter injection | Version `1.0.1` requires PHP 5.3+, fully compatible with PHP 7.2. Version `2.0` bumped to PHP 8.0+; version `3.0` to PHP 8.0+. Pin `^1.0` to guarantee PHP 7.2 users can inject any PSR-16 implementation. The package ships its own filesystem cache; `psr/simple-cache` is only needed when the caller provides their own adapter. |
### Swagger UI Assets
| Technology | Version | Purpose | Why |
|------------|---------|---------|-----|
| `swagger-api/swagger-ui` | `^5.0` | Pre-built Swagger UI JS/CSS/HTML assets bundled in Composer | This is the official Composer mirror of `swagger-ui-dist` npm package, published directly by swagger-api. Current version is 5.32.1 (released 2026-03-17). Zero PHP version requirements — it is purely static assets. Declaring it in `require` guarantees a pinned, offline-available version. No CDN dependency at runtime. |
- `vendor/swagger-api/swagger-ui/dist/swagger-ui.css`
- `vendor/swagger-api/swagger-ui/dist/swagger-ui-bundle.js`
- `vendor/swagger-api/swagger-ui/dist/swagger-ui-standalone-preset.js`
- `vendor/swagger-api/swagger-ui/dist/favicon-16x16.png`
- `vendor/swagger-api/swagger-ui/dist/favicon-32x32.png`
### PSR Interfaces
| Technology | Version | Purpose | Why |
|------------|---------|---------|-----|
| `psr/log` | `^1.1 \|\| ^2.0 \|\| ^3.0` | Optional PSR-3 logging for scan/generation errors | Wide constraint follows swagger-php 4.x itself; all three major versions support PHP 7.2. Avoid declaring a tighter constraint than what swagger-php uses or you create a version conflict in host projects. |
### Framework Integration: Nette
| Technology | Version | Purpose | Why |
|------------|---------|---------|-----|
| `nette/di` | `^3.0` | DI container extension for Nette projects | Standard Nette DI version for the PHP 7.2–8.4 range. Declared as `suggest` only, not `require` — the package must work without Nette. |
## Dev Tooling
| Tool | Version | Purpose | Notes |
|------|---------|---------|-------|
| `nette/tester` | `^2.4` | Unit and integration tests | Version 2.4.x supports PHP 7.2–8.2 (confirmed from composer.json). Version 2.5+ requires PHP 8.0+ — do not upgrade. Consistent with other internal packages. |
| `phpstan/phpstan` | `^1.0` | Static analysis | PHPStan 1.x requires PHP 7.4+ at runtime but analyzes code targeting PHP 7.2. PHPStan 2.x requires PHP 7.4+ and uses different rule API. Keep `^1.0` to match existing internal packages (`phpstan.neon` config patterns). CI runs PHPStan on PHP 7.4+. |
| `orisai/coding-standard` | `^3.0` | PHPCS coding standard | Requires PHP 7.4–8.4 at runtime. Consistent with other internal packages. Run in CI on PHP 7.4+, not on PHP 7.2 (dev tooling, not production code). |
| `dealerdirect/phpcodesniffer-composer-installer` | `^1.0` | Auto-installs PHPCS standards | Already required transitively by orisai/coding-standard. Declared in `config.allow-plugins`. |
## Alternatives Considered
| Category | Recommended | Alternative | Why Not |
|----------|-------------|-------------|---------|
| OpenAPI generator | `zircote/swagger-php ^4` | `zircote/swagger-php ^3` | v3 lacks OpenAPI 3.1 support; v5/v6 drop PHP 7.2 |
| OpenAPI generator | `zircote/swagger-php ^4` | Hand-rolled annotation parser | Massive unnecessary work; swagger-php is the ecosystem standard |
| YAML output | `symfony/yaml ^4.4+` | `spatie/array-to-xml`, `mustangostang/spyc` | symfony/yaml is already pulled in transitively by swagger-php; adding another YAML lib creates redundancy |
| PSR-16 interface | `psr/simple-cache ^1.0` | `psr/simple-cache ^2.0` or `^3.0` | v2/v3 require PHP 8.0+, incompatible with PHP 7.2 |
| Swagger UI assets | `swagger-api/swagger-ui` Composer | Manual copy of dist files committed to git | Committed binaries bloat the repo and make version upgrades manual; Composer package is official and versioned |
| Swagger UI assets | `swagger-api/swagger-ui` Composer | CDN link in HTML template | Violates "no CDN dependency" constraint; offline environments break |
| Testing | `nette/tester ^2.4` | `phpunit/phpunit` | PHPUnit 9+ dropped PHP 7.2; existing internal packages standardise on nette/tester |
| Static analysis | `phpstan/phpstan ^1.0` | `vimeo/psalm` | Psalm is used by swagger-php internally, not by our internal packages; phpstan is the established internal standard |
## Constraint Resolution: The PHP 7.2 Problem
- No union types (`int|string`) — PHP 8.0+
- No named arguments (`foo(bar: 1)`) — PHP 8.0+
- No nullsafe operator (`$a?->b()`) — PHP 8.0+
- No PHP 8 attributes (`#[Attribute]`) — PHP 8.0+
- No `match` expression — PHP 8.0+
- No constructor property promotion — PHP 8.0+
- No `readonly` properties — PHP 8.1+
- PHPStan 1.x: PHP 7.4+ at runtime — OK, CI uses PHP 7.4+
- orisai/coding-standard 3.x: PHP 7.4–8.4 — OK, CI uses PHP 7.4+
- nette/tester 2.4: PHP 7.2+ — OK, can even test on PHP 7.2
- PHP 7.2: nette/tester only (phpstan/phpcs run on 7.4+ in separate CI job)
- PHP 7.4: all tools
- PHP 8.0, 8.1, 8.2, 8.3, 8.4: all tools
## Composer `require` Section
## Version Compatibility Matrix
| Library | Version | PHP 7.2 | PHP 7.4 | PHP 8.0 | PHP 8.1 | PHP 8.2 | PHP 8.3 | PHP 8.4 | Confidence |
|---------|---------|---------|---------|---------|---------|---------|---------|---------|------------|
| zircote/swagger-php | ^4.0 | Yes (annotations only) | Yes | Yes | Yes (attributes) | Yes | Yes | Yes | HIGH — verified from raw composer.json on GitHub |
| doctrine/annotations | ^2.0 | Yes | Yes | Yes | Yes | Yes | Yes | Yes | HIGH — verified from Packagist (`^7.2 \|\| ^8.0`) |
| symfony/yaml | ^4.4 | Yes | Yes | No | No | No | No | No | HIGH — verified from raw composer.json |
| symfony/yaml | ^5.4 | Yes (>=7.2.5) | Yes | Yes | Yes | Yes | Yes | No | HIGH — verified from raw composer.json |
| symfony/yaml | ^6.4 | No | No | Yes | Yes | Yes | Yes | No | HIGH — Symfony 6 requires PHP 8.1 |
| symfony/yaml | ^7.0 | No | No | No | Yes | Yes | Yes | Yes | HIGH — Symfony 7 requires PHP 8.2 |
| psr/simple-cache | ^1.0 | Yes | Yes | Yes | Yes | Yes | Yes | Yes | HIGH — verified from raw composer.json |
| swagger-api/swagger-ui | ^5.0 | Yes | Yes | Yes | Yes | Yes | Yes | Yes | HIGH — pure assets, no PHP requirement |
| nette/tester | ^2.4 | Yes | Yes | Yes | Yes | Yes | No | No | HIGH — verified from raw composer.json (`>=7.2 <8.3`) |
| phpstan/phpstan | ^1.0 | No (runtime) | Yes | Yes | Yes | Yes | Yes | Yes | HIGH — runtime requires ^7.4\|^8.0; analyzes 7.2 code |
| orisai/coding-standard | ^3.0 | No (runtime) | Yes | Yes | Yes | Yes | Yes | Yes | HIGH — verified from Packagist (`7.4 - 8.4`) |
## Sources
- zircote/swagger-php 4.x composer.json: https://raw.githubusercontent.com/zircote/swagger-php/4.x/composer.json (HIGH confidence — primary source)
- zircote/swagger-php 3.x composer.json: https://raw.githubusercontent.com/zircote/swagger-php/3.x/composer.json (HIGH confidence)
- doctrine/annotations Packagist: https://packagist.org/packages/doctrine/annotations (HIGH confidence)
- psr/simple-cache 1.0.1 composer.json: https://raw.githubusercontent.com/php-fig/simple-cache/1.0.1/composer.json (HIGH confidence)
- swagger-api/swagger-ui Packagist: https://packagist.org/packages/swagger-api/swagger-ui (HIGH confidence — official package)
- swagger-ui-dist README: https://github.com/swagger-api/swagger-ui/blob/master/swagger-ui-dist-package/README.md (HIGH confidence)
- nette/tester 2.4.3 composer.json: https://raw.githubusercontent.com/nette/tester/v2.4.3/composer.json (HIGH confidence)
- phpstan/phpstan Packagist: https://packagist.org/packages/phpstan/phpstan (HIGH confidence)
- orisai/coding-standard Packagist: https://packagist.org/packages/orisai/coding-standard (HIGH confidence)
- symfony/yaml 4.4.0 composer.json: https://raw.githubusercontent.com/symfony/yaml/v4.4.0/composer.json (HIGH confidence)
- symfony/yaml 5.4.0 composer.json: https://raw.githubusercontent.com/symfony/yaml/v5.4.0/composer.json (HIGH confidence)
<!-- GSD:stack-end -->

<!-- GSD:conventions-start source:CONVENTIONS.md -->
## Conventions

Conventions not yet established. Will populate as patterns emerge during development.
<!-- GSD:conventions-end -->

<!-- GSD:architecture-start source:ARCHITECTURE.md -->
## Architecture

Architecture not yet mapped. Follow existing patterns found in the codebase.
<!-- GSD:architecture-end -->

<!-- GSD:workflow-start source:GSD defaults -->
## GSD Workflow Enforcement

Before using Edit, Write, or other file-changing tools, start work through a GSD command so planning artifacts and execution context stay in sync.

Use these entry points:
- `/gsd:quick` for small fixes, doc updates, and ad-hoc tasks
- `/gsd:debug` for investigation and bug fixing
- `/gsd:execute-phase` for planned phase work

Do not make direct repo edits outside a GSD workflow unless the user explicitly asks to bypass it.
<!-- GSD:workflow-end -->



<!-- GSD:profile-start -->
## Developer Profile

> Profile not yet configured. Run `/gsd:profile-user` to generate your developer profile.
> This section is managed by `generate-claude-profile` -- do not edit manually.
<!-- GSD:profile-end -->
