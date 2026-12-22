<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
namespace OCA\NMCTheme\L10N;

use OC\L10N\Factory;
use OC\L10N\LazyL10N;
use OCP\App\AppPathNotFoundException;
use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IUser;
use OCP\L10N\IFactory;
use OCP\L10N\ILanguageIterator;

class LanguageIteratorDecorator implements ILanguageIterator {
	private ILanguageIterator $decorated;
	/** @var string[] */
	private array $supported_locales = [];

	/**
	 * @param ILanguageIterator $decorated
	 * @param string[] $supported_locales
	 */
	public function __construct(ILanguageIterator $decorated, array $supported_locales) {
		$this->decorated = $decorated;
		$this->supported_locales = $supported_locales;
	}

	public function rewind(): void {
		$this->decorated->rewind();
	}

	public function current(): string {
		$locale = $this->decorated->current();

		if (empty($this->supported_locales) || in_array($locale, $this->supported_locales, true)) {
			return $locale;
		}

		return 'en';
	}

	public function next(): void {
		$this->decorated->next();
	}

	public function key(): int {
		return $this->decorated->key();
	}

	public function valid(): bool {
		return $this->decorated->valid();
	}
}

class FactoryDecorator implements IFactory {
	private Factory $decoratedFactory;
	private IConfig $config;
	private IAppManager $appManager;
	private string $serverRoot;

	/**
	 * cached instances
	 *
	 * It invalidates the instances from the decorated factory,
	 * but the instances are only referenced in get() anyway.
	 *
	 * @var string[][][] Translation matrix in the form
	 *                   translations[$lang][$app][$msg] => $translation
	 */
	protected array $instances = [];

	/**
	 * @var string[][][] Translation matrix in the form
	 *                   overrides[$lang][$app][$msg] => $translation
	 */
	protected array $overrides = [];

	/**
	 * NMCTheme restricts the available locales and translations
	 * to only a selectable set
	 *
	 * @var string[]
	 */
	protected array $supported_locales = [];

	public function __construct(
		IConfig $config,
		Factory $decoratedFactory,
		IAppManager $appManager,
		string $serverRoot,
	) {
		$this->config = $config;
		$this->decoratedFactory = $decoratedFactory;
		$this->appManager = $appManager;
		$this->serverRoot = rtrim($serverRoot, '/');

		// configuration for supported locales of nmctheme
		$supportedLocales = $this->config->getSystemValue('nmc_supported_locales', false);
		if (is_array($supportedLocales)) {
			// the default en must be always supported
			$this->supported_locales = array_unique(array_merge($supportedLocales, ['en_GB']));
		}
	}

	public function getDecorated(): Factory {
		return $this->decoratedFactory;
	}

	/**
	 * Filter by supported locales (if set)
	 */
	protected function filterLocale(string $locale): string {
		if (empty($this->supported_locales) || in_array($locale, $this->supported_locales, true)) {
			return $locale;
		}
		return 'en';
	}

	/**
	 * Filter a set of supported locales (if set)
	 *
	 * @param string[] $locales
	 * @return string[]
	 */
	protected function filterLocales(array $locales): array {
		if (empty($this->supported_locales)) {
			return $locales;
		}

		$filteredLocales = array_intersect($locales, $this->supported_locales);
		if (empty($filteredLocales)) {
			return ['en'];
		}

		// make sure that indexes are corrected
		return array_unique(array_values($filteredLocales));
	}

	protected function isSupportedLocale(string $locale): bool {
		return empty($this->supported_locales) || in_array($locale, $this->supported_locales, true);
	}

	/**
	 * Resolve the translation directory of a Nextcloud app.
	 *
	 * Use the public IAppManager API instead of relying on
	 * internal methods of the decorated Nextcloud factory.
	 *
	 * This also supports apps installed outside the default
	 * apps directory, such as MagentaCLOUD customapps.
	 */
	private function findL10nDir(string $app): string {
		if (in_array($app, ['core', 'lib'], true)) {
			$l10nDir = $this->serverRoot . '/' . $app . '/l10n';

			if (is_dir($l10nDir)) {
				return $l10nDir;
			}
		} elseif ($app !== '') {
			try {
				return rtrim($this->appManager->getAppPath($app), '/') . '/l10n';
			} catch (AppPathNotFoundException) {
				// App not found, fall back to core translations.
			}
		}

		return $this->serverRoot . '/core/l10n';
	}

	/**
	 * Get the translation files for an app and language.
	 *
	 * NMC compatibility:
	 * OC\L10N\Factory::getL10nFilesForApp() is a private
	 * method and must not be accessed by this decorator.
	 *
	 * Resolve translation files locally to avoid requiring
	 * a visibility modification in the Nextcloud core.
	 *
	 * The original app translations are loaded first,
	 * followed by optional Nextcloud theme translations.
	 *
	 * @return string[]
	 */
	private function getL10nFilesForApp(string $app, string $lang): array {
		// Reject invalid language identifiers and path traversal.
		if (!preg_match('/\A[a-zA-Z0-9_@-]+\z/', $lang)) {
			return [];
		}

		// Reject invalid app identifiers.
		if ($app !== $this->appManager->cleanAppId($app)) {
			return [];
		}

		$languageFiles = [];

		$l10nDir = $this->findL10nDir($app);
		$translationFile = $l10nDir . '/' . $lang . '.json';

		// Load the original translation file.
		if (is_file($translationFile)) {
			$languageFiles[] = $translationFile;
		}

		// Preserve support for traditional Nextcloud theme overrides.
		$theme = $this->config->getSystemValueString('theme', '');

		if (
			$theme !== ''
			&& preg_match('/\A[a-zA-Z0-9_-]+\z/', $theme)
			&& str_starts_with($translationFile, $this->serverRoot . '/')
		) {
			$relativePath = substr(
				$translationFile,
				strlen($this->serverRoot)
			);

			$themeFile = $this->serverRoot
				. '/themes/'
				. $theme
				. $relativePath;

			if (is_file($themeFile)) {
				$languageFiles[] = $themeFile;
			}
		}

		return $languageFiles;
	}

	/**
	 * @param string $app
	 * @param string $lang
	 * @return array<string,string>
	 */
	public function getTranslationsForApp($app, $lang): array {
		// if language is not supported - no translations
		if (!$this->isSupportedLocale((string)$lang)) {
			return [];
		}

		$translations = [];

		// Resolve translation files locally instead of accessing
		// the private method of the decorated factory.
		$l10nFilenames = $this->getL10nFilesForApp($app, $lang);

		foreach ($l10nFilenames as $filename) {
			$json = json_decode(file_get_contents($filename), true);
			if (!\is_array($json)) {
				$jsonError = json_last_error();
				\OC::$server->getLogger()->warning("Failed to load $filename - json error code: $jsonError", ['app' => 'l10n']);
			} else {
				if (array_key_exists('translations', $json)) {
					$translations = array_merge($translations, $json['translations']);
				}
			}
		}

		// lazy load theme overrides map once
		if (!isset($this->overrides[$lang])) {
			$this->overrides[$lang] = $this->getOverrides($lang);
		}

		$overrides = $this->overrides[$lang][$app] ?? [];
		return array_merge($translations, $overrides);
	}

	/**
	 * @param string $lang
	 * @return array<string,array<string,string>>
	 */
	public function getOverrides($lang): array {
		$overrides = [];

		// Resolve NMCTheme translation files locally.
		$l10nFilenames = $this->getL10nFilesForApp('nmctheme', $lang);

		if (!empty($l10nFilenames)) {
			$filename = $l10nFilenames[0];
			$json = json_decode(file_get_contents($filename), true);
			if (!\is_array($json)) {
				$jsonError = json_last_error() . '-' . json_last_error_msg();
				\OC::$server->getLogger()->warning("Failed to load $filename - json error: $jsonError", ['app' => 'l10n']);
			} else {
				$overrides = $json;
			}
		}

		foreach ($overrides as $app => $appOverride) {
			if (is_array($appOverride) && isset($appOverride['translations']) && is_array($appOverride['translations'])) {
				$overrides[$app] = $appOverride['translations'];
			} else {
				$overrides[$app] = [];
			}
		}

		return $overrides;
	}

	/**
	 * @return \OCP\IL10N
	 */
	public function get($app, $lang = null, $locale = null) {
		return new LazyL10N(function () use ($app, $lang, $locale) {
			$app = $this->appManager->cleanAppId($app);

			if ($lang !== null) {
				$lang = str_replace(["\0", '/', '\\', '..'], '', $lang);
			}

			$forceLang = $this->config->getSystemValue('force_language', false);
			if (is_string($forceLang)) {
				$lang = $forceLang;
			}

			$forceLocale = $this->config->getSystemValue('force_locale', false);
			if (is_string($forceLocale)) {
				$locale = $forceLocale;
			}

			if ($lang === null || !$this->languageExists($app, $lang)) {
				$lang = $this->findLanguage($app);
			}

			if ($locale === null || !$this->localeExists($locale)) {
				$locale = $this->findLocale($lang);
			}

			if (!isset($this->instances[$lang][$app])) {
				$translations = $this->getTranslationsForApp($app, $lang);

				$this->instances[$lang][$app] = new L10N(
					$this,
					$app,
					$lang,
					$locale,
					$translations
				);
			}

			return $this->instances[$lang][$app];
		});
	}

	/**
	 * Check whether NMCTheme provides translations for an app and language.
	 */
	public function hasOverrides(string $app, string $lang): bool {
		if (!$this->isSupportedLocale($lang)) {
			return false;
		}

		$this->overrides[$lang] ??= $this->getOverrides($lang);

		return !empty($this->overrides[$lang][$app]);
	}

	public function findLanguage(?string $appId = null): string {
		$language = $this->filterLocale(
			$this->decoratedFactory->findLanguage($appId)
		);

		// Preserve the original language selection for existing translations.
		if ($appId === null || $appId === '' || $language !== 'en') {
			return $language;
		}

		// Only extend language selection for apps without non-English
		// translations of their own.
		$availableLanguages = $this->decoratedFactory->findAvailableLanguages($appId);

		if (array_diff($availableLanguages, ['en']) !== []) {
			return $language;
		}

		$preferredLanguage = $this->filterLocale(
			$this->decoratedFactory->findLanguage('core')
		);

		if ($this->hasOverrides($appId, $preferredLanguage)) {
			return $preferredLanguage;
		}

		return $language;
	}

	public function findGenericLanguage(?string $appId = null): string {
		return $this->filterLocale($this->decoratedFactory->findGenericLanguage($appId));
	}

	public function findLocale($lang = null) {
		return $this->filterLocale($this->decoratedFactory->findLocale($lang));
	}

	public function findLanguageFromLocale(string $app = 'core', ?string $locale = null) {
		return $this->filterLocale($this->decoratedFactory->findLanguageFromLocale($app, $locale));
	}

	public function findAvailableLanguages($app = null): array {
		return $this->filterLocales($this->decoratedFactory->findAvailableLanguages($app));
	}

	public function findAvailableLocales() {
		return array_filter($this->decoratedFactory->findAvailableLocales(), function ($lang) {
			return in_array($lang['code'], $this->supported_locales, true);
		});
	}

	public function languageExists($app, $lang) {
		if (!$this->isSupportedLocale((string)$lang)) {
			return false;
		}

		return $this->decoratedFactory->languageExists($app, $lang);
	}

	public function getLanguageDirection(string $language): string {
		return $this->decoratedFactory->getLanguageDirection($language);
	}

	public function localeExists($locale): bool {
		if (!$this->isSupportedLocale((string)$locale)) {
			return false;
		}

		return $this->decoratedFactory->localeExists($locale);
	}

	public function getLanguageIterator(?IUser $user = null): ILanguageIterator {
		return new LanguageIteratorDecorator(
			$this->decoratedFactory->getLanguageIterator($user),
			$this->supported_locales
		);
	}

	public function getLanguages(): array {
		$languages = $this->decoratedFactory->getLanguages();

		if (empty($this->supported_locales)) {
			return $languages;
		}

		$commonLanguages = array_filter($languages['commonLanguages'], function ($lang) {
			return in_array($lang['code'], $this->supported_locales, true);
		});
		$otherLanguages = array_filter($languages['otherLanguages'], function ($lang) {
			return in_array($lang['code'], $this->supported_locales, true);
		});

		return [
			'commonLanguages' => array_values($commonLanguages),
			'otherLanguages' => array_values($otherLanguages),
		];
	}

	public function getUserLanguage(?IUser $user = null): string {
		return $this->filterLocale($this->decoratedFactory->getUserLanguage($user));
	}
}
