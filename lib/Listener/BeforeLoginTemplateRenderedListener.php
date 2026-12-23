<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Listener;

use OCA\NMCTheme\Service\TemplateAssetsService;
use OCA\Theming\Util;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * @implements IEventListener<BeforeLoginTemplateRenderedEvent>
 */
class BeforeLoginTemplateRenderedListener implements IEventListener {
	/**
	 * @psalm-api
	 */
	public function __construct(
		private readonly TemplateAssetsService $assets,
		private readonly Util $themingUtil,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof BeforeLoginTemplateRenderedEvent) {
			return;
		}

		$response = $event->getResponse();

		if ($response->getStatus() >= 400 && $response->getStatus() < 600) {
			$params = $response->getParams();
			$params['bodyid'] = 'body-status';
			$response->setParams($params);
		}

		$cacheBuster = $this->themingUtil->getCacheBuster();

		foreach ($this->assets->getStylesheetHeaders($cacheBuster) as $attributes) {
			\OCP\Util::addHeader('link', $attributes, '');
		}
	}
}
