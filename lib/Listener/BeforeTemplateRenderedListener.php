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

use OC\Security\CSP\ContentSecurityPolicyNonceManager;
use OCA\NMCTheme\Service\TemplateAssetsService;
use OCA\NMCTheme\Service\UserMenuInitialStateService;
use OCA\Theming\Util;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\Template\PublicTemplateResponse;
use OCP\AppFramework\Http\Template\SimpleMenuAction;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;

/**
 * @implements IEventListener<BeforeTemplateRenderedEvent>
 */
class BeforeTemplateRenderedListener implements IEventListener {
	private const string HELP_URL = 'https://cloud.telekom-dienste.de/hilfe';
	private const string OPEN_SOURCE_URL = 'https://static.magentacloud.de/licences/webui.htm';
	private const string DATA_PRIVACY_URL = 'https://static.magentacloud.de/Datenschutz';
	private const string IMPRINT_URL = 'https://www.telekom.de/impressum';

	// keeps Download as the primary button
	private const int LEGAL_ACTION_PRIORITY = 1000;

	/**
	 * @psalm-api
	 */
	public function __construct(
		private readonly IURLGenerator $urlGenerator,
		private readonly ContentSecurityPolicyNonceManager $nonceManager,
		private readonly Util $themingUtil,
		private readonly INavigationManager $navManager,
		private readonly IL10N $l,
		private readonly TemplateAssetsService $assets,
		private readonly UserMenuInitialStateService $userMenuState,
	) {
	}

	/**
	 * FIXME The navigation bar entry for Photos app has label photos, but the app
	 * is also managing videos. Unfortunately, changing the translations for Photos to
	 * Media also changes
	 *
	 * The final fix in photos app should change the folder name with separate labels
	 * for appname and
	 *
	 * Meanwhile, we can "teach" the navigation manager to rename photos app in menu.
	 */
	protected function fixPhotosAppName(): void {
		$entries = $this->navManager->getAll();

		if (isset($entries['photos'])) {
			$entry = $entries['photos'];
			$entry['name'] = $this->l->t('PhotosMedia');
			$entry['order'] ??= 100;

			// Remove fields computed by the navigation manager.
			unset(
				$entry['active'],
				$entry['default'],
				$entry['unread'],
			);

			$this->navManager->add($entry);
		}
	}

	protected function addLegalLinksToPublicMenu(PublicTemplateResponse $response): void {
		// core always promotes the first action to the primary button, so pages without
		// their own actions (e.g. public photo albums) get a hidden placeholder in that slot
		if ($response->getActionCount() === 0) {
			$response->setHeaderActions([
				new SimpleMenuAction('nmc-primary-placeholder', '', 'icon-nmc-primary-placeholder', '#', 0),
			]);
		}

		$response->setHeaderActions([
			new SimpleMenuAction('nmc-help', $this->l->t('Faq'), 'icon-nmc-help', self::HELP_URL, self::LEGAL_ACTION_PRIORITY),
			new SimpleMenuAction('nmc-open-source', $this->l->t('Open Source information'), 'icon-nmc-open-source', self::OPEN_SOURCE_URL, self::LEGAL_ACTION_PRIORITY + 1),
			new SimpleMenuAction('nmc-data-privacy', $this->l->t('Data privacy'), 'icon-nmc-data-privacy', self::DATA_PRIVACY_URL, self::LEGAL_ACTION_PRIORITY + 2),
			new SimpleMenuAction('nmc-imprint', $this->l->t('Imprint'), 'icon-nmc-imprint', self::IMPRINT_URL, self::LEGAL_ACTION_PRIORITY + 3),
		]);
	}

	/**
	 * The registration of Magenta themes is only done
	 * if rendering in browser takes place. (and not in
	 * application bootstrapping).
	 */
	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof BeforeTemplateRenderedEvent) {
			return;
		}

		$response = $event->getResponse();

		$this->userMenuState->provideFor($response);

		// FIXME as long as photos app has photos as internal label and appname label
		if ($response->getRenderAs() === TemplateResponse::RENDER_AS_USER
			 || $response->getRenderAs() === TemplateResponse::RENDER_AS_PUBLIC) {
			$this->fixPhotosAppName();
		}

		if ($response instanceof PublicTemplateResponse) {
			$this->addLegalLinksToPublicMenu($response);
		}

		if (($response->getStatus() >= 400) && ($response->getStatus() < 600)) {
			// render client error states with own layout => own #body-status id
			$tmplparams = $response->getParams();
			$tmplparams['bodyid'] = 'body-status';
			$response->setParams($tmplparams);
		}

		$cacheBuster = $this->themingUtil->getCacheBuster();

		// add own mimetypelist from the dynamic service endpoint
		$mimetypelist = $this->urlGenerator->linkToRoute('nmctheme.MimeIcon.getMimeTypeList');
		\OCP\Util::addHeader('script',
			[
				'nonce' => $this->nonceManager->getNonce(),
				'src' => $mimetypelist . '?nmcv=' . $cacheBuster ],
			'');

		foreach ($this->assets->getStylesheetHeaders($cacheBuster, includeComponentStyles: true) as $attributes) {
			\OCP\Util::addHeader('link', $attributes, '');
		}

		// you can add additional styles, links and scripts before rendering
		\OCP\Util::addScript('nmctheme', 'nmctheme-nmclogo', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-nmcheader', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-nmclegal', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-nmcfiles', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-mimetypes', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-skipactions', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-searchfavorites', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-viewportmetrics', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-imageeditor', 'core');
		\OCP\Util::addScript('nmctheme', 'nmctheme-filessettings', 'files');
		\OCP\Util::addScript('nmctheme', 'nmctheme-filelistplugin', 'files');
		\OCP\Util::addScript('nmctheme', 'nmctheme-trashbinfix', 'files');
	}
}
