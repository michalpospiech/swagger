<?php declare(strict_types=1);

namespace MichalPospiech\Swagger\Tests\Fixtures\Attributes;

use OpenApi\Attributes as OA;

#[OA\Info(title: 'Attrs Test', version: '1.0.0')]
class SampleController
{

	#[OA\Get(
		path: '/api/attrs-test',
		summary: 'Attributes test endpoint',
		responses: [
			new OA\Response(response: '200', description: 'Success'),
		]
	)]
	public function index(): void
	{
	}

}
