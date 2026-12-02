<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Contract;

use OpenApi\Annotations\OpenApi;
use RuntimeException;

interface GeneratorAdapterInterface
{

	/**
	 * Scan source paths and generate an OpenAPI specification object.
	 *
	 * @param array<string> $paths Absolute paths to directories/files to scan
	 * @param array<string> $excludePaths Paths to exclude from scanning
	 * @param string $version OpenAPI version ('3.0' or '3.1')
	 * @throws RuntimeException If no annotations/attributes found or version unsupported
	 */
	public function scan(array $paths, array $excludePaths, string $version): OpenApi;

}
