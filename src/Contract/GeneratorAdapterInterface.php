<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Contract;

interface GeneratorAdapterInterface
{

	/**
	 * Scan source paths and generate an OpenAPI specification object.
	 *
	 * @param array<string> $paths Absolute paths to directories/files to scan
	 * @param array<string> $excludePaths Paths to exclude from scanning
	 * @param string $version OpenAPI version ('3.0' or '3.1')
	 * @return \OpenApi\Annotations\OpenApi
	 * @throws \RuntimeException If no annotations/attributes found or version unsupported
	 */
	public function scan(array $paths, array $excludePaths, string $version);

}
