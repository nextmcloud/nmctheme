<?php

declare(strict_types=1);

/**
 * This is a modification of the original L10N file
 * in nextcloud lib.
 *
 * The reading of the files is moves to the lazy initialisation
 * of the L10N instances so that the translation map could be constructed
 * with different strategies. We need this to merge overrides with the
 * original translations.
 *
 * @author Christoph Wurst <christoph@winzerhof-wurst.at>
 * @author Georg Ehrke <oc.list@georgehrke.com>
 * @author Joas Schilling <coding@schilljs.com>
 * @author Roeland Jago Douma <roeland@famdouma.nl>
 * @author Thomas Citharel <nextcloud@tcit.fr>
 * @author Bernd.Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * @license AGPL-3.0
 *
 */

namespace OCA\NMCTheme\L10N;

use OC\L10N\L10N as CoreL10N;
use OC\L10N\L10NString as CoreL10NString;
use OCP\L10N\IFactory;

/**
 * Nextcloud localization with pre-merged MagentaCLOUD translations.
 */
class L10N extends CoreL10N {
	/**
	 * @param array<string, string|string[]> $translations
	 */
	public function __construct(
		IFactory $factory,
		string $app,
		string $lang,
		?string $locale,
		private readonly array $translations,
	) {
		parent::__construct($factory, $app, $lang, $locale, []);
	}

	/**
	 * @return array<string, string|string[]>
	 */
	#[\Override]
	public function getTranslations(): array {
		return $this->translations;
	}

	#[\Override]
	public function n(
		string $text_singular,
		string $text_plural,
		int $count,
		array $parameters = [],
	): string {
		$identifier = "_{$text_singular}_::_{$text_plural}_";

		if (isset($this->translations[$identifier])) {
			return (string)new CoreL10NString(
				$this,
				$identifier,
				$parameters,
				$count,
			);
		}

		return parent::n($text_singular, $text_plural, $count, $parameters);
	}
}
