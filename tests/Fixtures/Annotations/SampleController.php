<?php declare(strict_types = 1);

namespace MichalPospiech\Swagger\Tests\Fixtures\Annotations;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(title="Test API", version="1.0.0")
 */
class SampleController
{

	/**
	 * @OA\Get(
	 *     path="/api/test",
	 *     summary="Test endpoint",
	 *     @OA\Response(response="200", description="Success")
	 * )
	 */
	public function index(): void
	{
	}

}
