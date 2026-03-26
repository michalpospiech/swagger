<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Spec;

use eSportsCZ\Swagger\Contract\GeneratorAdapterInterface;
use OpenApi\Annotations\OpenApi;
use OpenApi\Generator;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use function count;

/**
 * Adapter for swagger-php v3 (zircote/swagger-php ^3.7).
 *
 */
class V3GeneratorAdapter implements GeneratorAdapterInterface
{

	/**
	 * Scan source paths and generate an OpenAPI specification object using swagger-php v3.
	 *
	 * swagger-php v3 only supports OpenAPI 3.0. If version '3.1' is requested,
	 * a RuntimeException is thrown — use V4GeneratorAdapter for OpenAPI 3.1 support.
	 *
	 * @param array<string> $paths Absolute paths to directories/files to scan
	 * @param array<string> $excludePaths Paths to exclude from scanning
	 * @param string $version OpenAPI version ('3.0' or '3.1')
	 * @throws RuntimeException If version is '3.1' or no annotations found
	 */
	public function scan(array $paths, array $excludePaths, string $version): OpenApi
	{
		if ($version === '3.1') {
			throw new RuntimeException(
				'OpenAPI 3.1 requires swagger-php v4 (PHP 7.4+). '
				. 'Install zircote/swagger-php:^4.0 or use version 3.0.'
			);
		}

		if (count($excludePaths) === 0) {
			$result = Generator::scan($paths);
		} else {
			$finder = new Finder();
			$finder->files()->name('*.php')->in($paths);

			foreach ($excludePaths as $excludePath) {
				$finder->exclude($excludePath);
			}

			$result = Generator::scan($finder);
		}

		if ($result === null) {
			throw new RuntimeException(
				'swagger-php returned null — no OpenAPI annotations found in the provided paths.'
			);
		}

		return $result;
	}

}
