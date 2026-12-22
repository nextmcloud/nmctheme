<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme;

use OCA\NMCTheme\AppInfo\Application;
use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCP\App\IAppManager;
use OCP\IURLGenerator;
use OCP\Preview\IMimeIconProvider;

class MimeIconProviderDecorator implements IMimeIconProvider {
	public function __construct(
		private readonly MimeTypeAliasResolver $aliasResolver,
		private readonly IAppManager $appManager,
		private readonly IURLGenerator $urlGenerator,
	) {
	}

	#[\Override]
	public function getMimeIconUrl(string $mime): ?string {
		if ($mime === '') {
			return null;
		}

		$mime = $this->aliasResolver->resolve($mime);

		$appPath = $this->appManager->getAppPath(Application::APP_ID);

		$iconNames = array_unique([
			str_replace('/', '-', $mime),
			explode('/', $mime, 2)[0],
		]);

		foreach ($iconNames as $iconName) {
			if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.+-]*\z/', $iconName)) {
				continue;
			}

			$file = 'img/filetypes/' . $iconName . '.svg';

			if (!is_file($appPath . '/' . $file)) {
				continue;
			}

			return $this->urlGenerator->getAbsoluteURL(
				$this->urlGenerator->linkTo(Application::APP_ID, $file),
			);
		}

		return null;
	}
}
