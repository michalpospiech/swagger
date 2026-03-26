<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Ui;

final class AssetLocator
{

	/** @var array<string, string> */
	private static $contentTypes = [
		'js' => 'application/javascript',
		'css' => 'text/css',
		'png' => 'image/png',
		'map' => 'application/json',
		'html' => 'text/html; charset=UTF-8',
	];

	public function getDistPath(): string
	{
		return $this->resolveVendorDir() . '/swagger-api/swagger-ui/dist';
	}

	public function getAssetPath(string $filename): string
	{
		return $this->getDistPath() . '/' . $filename;
	}

	public function getContentType(string $filename): string
	{
		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

		return self::$contentTypes[$ext] ?? 'application/octet-stream';
	}

	private function resolveVendorDir(): string
	{
		if (class_exists(\Composer\Autoload\ClassLoader::class)) {
			$reflection = new \ReflectionClass(\Composer\Autoload\ClassLoader::class);
			$fileName = $reflection->getFileName();
			if ($fileName !== false) {
				return dirname(dirname($fileName));
			}
		}

		return getcwd() . '/vendor';
	}

}
