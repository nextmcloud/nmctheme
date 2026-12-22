<?php

declare(strict_types=1);

namespace OCA\NMCTheme\Controller;

use OCA\NMCTheme\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;

/**
 * @psalm-api
 */
class TouchIconController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly IAppManager $appManager,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Return the MagentaCLOUD touch icon for all apps.
	 *
	 * The app parameter is retained for route compatibility.
	 * @psalm-suppress PossiblyUnusedParam
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	public function getTouchIcon(string $app = 'core'): DataDisplayResponse {
		$iconPath = $this->appManager->getAppPath(Application::APP_ID)
			. '/img/favicon-touch.png';

		if (!is_file($iconPath) || !is_readable($iconPath)) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
		}

		$icon = file_get_contents($iconPath);

		if ($icon === false) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
		}

		$response = new DataDisplayResponse(
			$icon,
			Http::STATUS_OK,
			['Content-Type' => 'image/png'],
		);

		$response->cacheFor(86400);

		return $response;
	}
}
