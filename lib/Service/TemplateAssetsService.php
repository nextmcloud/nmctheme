<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Service;

use OCA\NMCTheme\AppInfo\Application;
use OCP\IURLGenerator;

class TemplateAssetsService {
	private const array STYLESHEETS = [
		'telekom-design-tokens.ods.css',
		'nmcdefault.css',
		'nmcstyle.css',
		'icons.css',
	];

	private const array COMPONENT_STYLESHEETS = [
		'nmctheme-skipactions.css',
		'nmctheme-filessettings.css',
	];

	/**
	 * @psalm-api
	 */
	public function __construct(
		private readonly IURLGenerator $urlGenerator,
	) {
	}

	/**
	 * @return list<array{rel: string, href: string}>
	 */
	public function getStylesheetHeaders(
		string $cacheBuster,
		bool $includeComponentStyles = false,
	): array {
		return array_map(
			fn (string $style): array => [
				'rel' => 'stylesheet',
				'href' => $this->urlGenerator->linkTo(
					Application::APP_ID,
					'css/' . $style,
				) . '?nmcv=' . $cacheBuster,
			],
			$includeComponentStyles
				? [...self::STYLESHEETS, ...self::COMPONENT_STYLESHEETS]
				: self::STYLESHEETS,
		);
	}
}
