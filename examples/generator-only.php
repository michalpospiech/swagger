<?php declare(strict_types = 1);

/**
 * OpenAPI generator only - no Swagger UI (MOD-01).
 *
 * Use this pattern when you only need to expose the OpenAPI specification
 * (for API clients, code generators, Postman collections, etc.)
 * without hosting a Swagger UI.
 *
 * The spec is generated from annotations/attributes in the configured scan paths
 * and returned as JSON (or YAML when symfony/yaml is installed).
 */

require __DIR__ . '/../vendor/autoload.php';

use MichalPospiech\Swagger\Spec\SpecGenerator;
use MichalPospiech\Swagger\SwaggerConfig;

$config = (new SwaggerConfig())
    ->setScanPaths([__DIR__ . '/../src/Api'])
    ->setOutputFormat('json')
    ->setCachePath(__DIR__ . '/../temp/swagger');

$generator = new SpecGenerator($config);
$json      = $generator->generate();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate');
echo $json;
