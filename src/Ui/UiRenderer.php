<?php declare(strict_types = 1);

namespace eSportsCZ\Swagger\Ui;

use eSportsCZ\Swagger\SwaggerConfig;
use function array_merge;
use function count;
use function htmlspecialchars;
use function json_encode;
use const ENT_QUOTES;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;

final class UiRenderer
{

	public function render(
		SwaggerConfig $config,
		string $specUrl,
		string $cssUrl,
		string $jsUrl,
		string $standaloneJsUrl
	): string
	{
		$uiConfig = $this->buildUiConfig($config, $specUrl);
		$configJson = json_encode($uiConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
		$title = htmlspecialchars($config->getTitle(), ENT_QUOTES, 'UTF-8');

		$customCssHtml = '';
		$customCss = $config->getCustomCss();

		if ($customCss !== null && $customCss !== '') {
			$customCssHtml = "\n    <style>{$customCss}</style>";
		}

		return <<<HTML
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <title>{$title}</title>
    <link rel="stylesheet" type="text/css" href="{$cssUrl}" />{$customCssHtml}
  </head>
  <body style="margin: 0;">
    <div id="swagger-ui"></div>
    <script src="{$jsUrl}" charset="UTF-8"></script>
    <script src="{$standaloneJsUrl}" charset="UTF-8"></script>
    <script>
      window.ui = SwaggerUIBundle(Object.assign({
        presets: [
          SwaggerUIBundle.presets.apis,
          SwaggerUIStandalonePreset
        ],
        plugins: [
          SwaggerUIBundle.plugins.DownloadUrl
        ],
        layout: "StandaloneLayout"
      }, {$configJson}));
    </script>
  </body>
</html>
HTML;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function buildUiConfig(SwaggerConfig $config, string $specUrl): array
	{
		$base = [
			'dom_id' => '#swagger-ui',
			'persistAuthorization' => $config->isPersistAuthorization(),
			'tryItOutEnabled' => $config->isTryItOutEnabled(),
			'docExpansion' => $config->getDocExpansion(),
			'deepLinking' => true,
		];

		$specUrls = $config->getSpecUrls();

		if ($specUrls !== null && count($specUrls) > 0) {
			$base['urls'] = $specUrls;
			$primaryName = $config->getSpecUrlsPrimaryName();

			if ($primaryName !== null) {
				$base['urls.primaryName'] = $primaryName;
			}
		} else {
			$base['url'] = $specUrl;
		}

		// D-09: uiOptions override typed setters; array_merge so uiOptions win
		return array_merge($base, $config->getUiOptions());
	}

}
