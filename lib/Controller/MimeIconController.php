<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Controller;

use OCA\NMCTheme\AppInfo\Application;
use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\NoSameSiteCookieRequired;
use OCP\AppFramework\Http\Attribute\NoTwoFactorRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Class MimeIconController
 * Delivers icons for filelist depending on mimetype.
 * If no icon is overridden in nmctheme, the server icon is delivered.
 * If none is found, and unknown icon is delivered
 *
 * @psalm-api
 */
class MimeIconController extends Controller {
	public const array FOLDER_ICON_FILES = [
		'folder',
		'folder-encrypted',
		'folder-shared',
		'folder-public',
		'folder-external',
	];

	public function __construct(
		IRequest $request,
		private readonly MimeTypeAliasResolver $aliasResolver,
		private readonly IAppManager $appManager,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Return the resolved MIME aliases for JavaScript consumers.
	 */
	#[NoCSRFRequired]
	#[PublicPage]
	#[NoSameSiteCookieRequired]
	#[NoTwoFactorRequired]
	public function getMimeTypeList(): DataDisplayResponse {
		$aliases = $this->aliasResolver->getResolvedAliases();

		$files = array_map(
			static fn (string $name): string => str_replace('/', '-', $name),
			array_merge(self::FOLDER_ICON_FILES, array_values($aliases)),
		);

		$files = array_values(array_unique($files));

		sort($files);

		$payload = [
			'aliases' => (object)$aliases,
			'files' => $files,
			'themes' => [],
		];

		$javascript = 'OC.MimeTypeList=' . json_encode(
			$payload,
			JSON_PRETTY_PRINT
				| JSON_UNESCAPED_SLASHES
				| JSON_THROW_ON_ERROR
				| JSON_HEX_TAG,
		) . ';';

		$response = new DataDisplayResponse(
			$javascript,
			Http::STATUS_OK,
			['Content-Type' => 'application/javascript;charset=utf-8'],
		);

		$response->cacheFor(86400);

		return $response;
	}

	/**
	 * Return the SVG icon for the requested file type.
	 */
	#[NoCSRFRequired]
	#[PublicPage]
	#[NoSameSiteCookieRequired]
	#[NoTwoFactorRequired]
	public function getMimeIcon(string $iconname): DataDisplayResponse {
		if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.+-]*\z/', $iconname)) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
		}

		$themeImgPath = $this->appManager->getAppPath(Application::APP_ID)
			. '/img/filetypes/';

		$coreImgPath = \OC::$SERVERROOT . '/core/img/filetypes/';

		$iconNames = array_unique([
			$iconname,
			explode('-', $iconname, 2)[0],
		]);

		$icon = null;

		foreach ($iconNames as $name) {
			$icon = $this->readIcon($themeImgPath . $name . '.svg')
				?? $this->readIcon($coreImgPath . $name . '.svg');

			if ($icon !== null) {
				break;
			}
		}

		if ($icon === null) {
			$this->logger->warning(
				'Unmapped MIME icon: {icon}',
				['icon' => $iconname],
			);

			$icon = $this->readIcon(
				$themeImgPath . 'unknown-file.svg',
			);
		}

		if ($icon === null) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
		}

		$response = new DataDisplayResponse(
			$icon,
			Http::STATUS_OK,
			['Content-Type' => 'image/svg+xml'],
		);

		$response->cacheFor(86400);

		return $response;
	}

	private function readIcon(string $path): ?string {
		if (!is_file($path) || !is_readable($path)) {
			return null;
		}

		$content = file_get_contents($path);

		return $content === false ? null : $content;
	}
}
