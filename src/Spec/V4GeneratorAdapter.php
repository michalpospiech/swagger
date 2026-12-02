<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Spec;

use MichalPospiech\Swagger\Contract\GeneratorAdapterInterface;
use OpenApi\Annotations\OpenApi;
use OpenApi\Generator;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use function count;

/**
 * Adapter for swagger-php releases with Generator::setVersion() (4.2+ and 5.x-7.x).
 *
 * Supports OpenAPI 3.0 and 3.1 via Generator::setVersion().
 * Handles the nullable return from the generate() method.
 */
class V4GeneratorAdapter implements GeneratorAdapterInterface
{

	/**
	 * Scan source paths and generate an OpenAPI specification object.
	 *
	 * The version string is normalized: '3.0' becomes '3.0.0', '3.1' becomes '3.1.0',
	 * as required by swagger-php's setVersion() method.
	 *
	 * @param array<string> $paths Absolute paths to directories/files to scan
	 * @param array<string> $excludePaths Paths to exclude from scanning
	 * @param string $version OpenAPI version ('3.0' or '3.1')
	 * @throws RuntimeException If no annotations/attributes found in the provided paths
	 */
	public function scan(array $paths, array $excludePaths, string $version): OpenApi
	{
		$normalizedVersion = $version === '3.1' ? '3.1.0' : '3.0.0';

		$generator = new Generator();
		$generator->setVersion($normalizedVersion);

		if (count($excludePaths) === 0) {
			$sources = $paths;
		} else {
			$finder = new Finder();
			$finder->files()->name('*.php')->in($paths);

			foreach ($excludePaths as $excludePath) {
				$finder->exclude($excludePath);
			}

			$sources = $finder;
		}

		$openApi = $generator->generate($sources);

		if ($openApi === null) {
			throw new RuntimeException(
				'swagger-php returned null - no OpenAPI annotations or attributes found in the provided paths.',
			);
		}

		return $openApi;
	}

}
