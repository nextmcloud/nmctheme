<?php

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Deviates I10N load requests to nmctheme for translation
 * overrides directly after registering the original translations
 *
 */

namespace OCA\NMCTheme;

use OC\Template\JSCombiner;
use OC\Template\JSResourceLocator;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use Psr\Log\LoggerInterface;

class JSResourceLocatorExtension extends JSResourceLocator {
	public function __construct(
		LoggerInterface $logger,
		IConfig $config,
		JSCombiner $jsCombiner,
		IAppManager $appManager,
		private readonly IFactory $factory,
		private readonly IURLGenerator $urlGenerator,
	) {
		parent::__construct($logger, $config, $jsCombiner, $appManager);
	}

	#[\Override]
	public function doFind(string $resource): void {
		if (
			$this->factory instanceof FactoryDecorator
			&& preg_match(
				'~\A([a-zA-Z0-9_-]*)/l10n/([a-zA-Z0-9_@-]+)\z~',
				$resource,
				$matches,
			)
		) {
			$app = $matches[1] === '' ? 'core' : $matches[1];
			$lang = $matches[2];

			$catalog = $this->factory->getTranslationCatalog($app, $lang);

			if ($catalog['translations'] !== []) {
				$route = $this->urlGenerator->linkToRoute(
					'nmctheme.L10NAppend.getTranslations',
					[
						'app' => $app,
						'lang' => $lang,
					],
				);

				// Separate the route prefix from app/l10n/language.js.
				$webRoot = dirname($route, 3);
				$file = substr($route, strlen($webRoot) + 1);

				$this->append(
					$this->serverroot,
					$file,
					$webRoot,
					false,
				);

				return;
			}
		}

		parent::doFind($resource);
	}
}
