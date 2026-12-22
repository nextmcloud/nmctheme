<?php

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Controller;

use OCA\NMCTheme\AppInfo\Application;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;

/**
 * Overrides app translations by theme translations
 * for JavaScript.
 *
 * @psalm-api
 */
class L10NAppendController extends Controller {

	protected FactoryDecorator $factory;

	public function __construct(
		IRequest $request,
		FactoryDecorator $factory,
	) {
		parent::__construct(Application::APP_ID, $request);
		$this->factory = $factory;
	}

	/**
	 * @NoSameSiteCookieRequired
	 * @NoTwoFactorRequired
	 *
	 * @param string $app
	 * @param string $lang
	 */
	#[NoCSRFRequired]
	#[PublicPage]
	public function getTranslations(string $app, string $lang): DataDisplayResponse {
		$app = $app === '' ? 'core' : $app;

		$catalog = $this->factory->getTranslationCatalog(
			$app,
			$lang,
		);

		$registrations = '';

		if ($catalog['translations'] !== []) {
			$registrations = sprintf(
				"OC.L10N.register(%s, %s,\n%s);",
				json_encode($app, JSON_THROW_ON_ERROR | JSON_HEX_TAG),
				json_encode(
					$catalog['translations'],
					JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_HEX_TAG,
				),
				json_encode(
					$catalog['pluralForm'],
					JSON_THROW_ON_ERROR | JSON_HEX_TAG,
				),
			);
		}

		$response = new DataDisplayResponse(
			$registrations,
			Http::STATUS_OK,
			['Content-Type' => 'application/javascript;charset=utf-8'],
		);

		$response->cacheFor(86400);

		return $response;
	}
}
