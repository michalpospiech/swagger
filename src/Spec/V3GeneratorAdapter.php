<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Spec;

use MichalPospiech\Swagger\Contract\GeneratorAdapterInterface;
use OpenApi\Annotations\OpenApi;
use OpenApi\Generator;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use function count;

/**
 * Adapter for swagger-php releases without Generator::setVersion() (4.1.x).
 *
 * Only OpenAPI 3.0 is supported. Uses the instance API (new Generator())->generate(),
 * which exists in every supported swagger-php version (the static Generator::scan()
 * was removed in swagger-php 6).
 */
class V3GeneratorAdapter implements GeneratorAdapterInterface
{

	/**
	 * Scan source paths and generate an OpenAPI specification object.
	 *
	 * Without Generator::setVersion() only OpenAPI 3.0 can be produced. If version '3.1' is requested,
	 * a RuntimeException is thrown - use V4GeneratorAdapter for OpenAPI 3.1 support.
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
				'OpenAPI 3.1 requires a swagger-php version with Generator::setVersion(). '
				. 'Upgrade zircote/swagger-php or use version 3.0.',
			);
		}

		$generator = new Generator();

		if (count($excludePaths) === 0) {
			$result = $generator->generate($paths);
		} else {
			$finder = new Finder();
			$finder->files()->name('*.php')->in($paths);

			foreach ($excludePaths as $excludePath) {
				$finder->exclude($excludePath);
			}

			$result = $generator->generate($finder);
		}

		if ($result === null) {
			throw new RuntimeException(
				'swagger-php returned null - no OpenAPI annotations found in the provided paths.',
			);
		}

		return $result;
	}

}
