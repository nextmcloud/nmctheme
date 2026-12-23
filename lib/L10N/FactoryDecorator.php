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
use Psr\Log\LoggerInterface;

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

	#[\Override]
	public function rewind(): void {
		$this->decorated->rewind();
	}

	#[\Override]
	public function current(): string {
		$locale = $this->decorated->current();

		if (empty($this->supported_locales) || in_array($locale, $this->supported_locales, true)) {
			return $locale;
		}

		return 'en';
	}

	#[\Override]
	public function next(): void {
		$this->decorated->next();
	}

	#[\Override]
	public function key(): int {
		return $this->decorated->key();
	}

	#[\Override]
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
	 * @var array<string, array<string, array<string, L10N>>>
	 */
	protected array $instances = [];

	/**
	 * @var array<string, array<string, array<string, string|string[]>>> Translation matrix in the form
	 *                                                                   overrides[$lang][$app][$msg] => $translation
	 */
	protected array $overrides = [];

	/**
	 * @var array<string, array<string, string>>
	 */
	private array $overridePluralForms = [];

	/**
	 * Cached translation catalogs by language and app.
	 */
	private array $catalogs = [];

	/**
	 * @var array<string, list<string>>|null
	 */
	private ?array $overrideLanguages = null;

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
		private readonly LoggerInterface $logger,
	) {
		$this->config = $config;
		$this->decoratedFactory = $decoratedFactory;
		$this->appManager = $appManager;
		$this->serverRoot = rtrim($serverRoot, '/');

		// configuration for supported locales of nmctheme
		$supportedLocales = $this->config->getSystemValue('nmc_supported_locales', false);
		if (is_array($supportedLocales)) {
			// the default en must be always supported
			$this->supported_locales = array_unique(array_merge($supportedLocales, ['en', 'en_GB']));
		}
	}

	/**
	 * @psalm-api
	 */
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
	 * @param string|null $app
	 * @param string $lang
	 * @return array<string, string|string[]>
	 */
	public function getTranslationsForApp($app, $lang): array {
		return $this->getTranslationCatalog(
			$app ?? 'core',
			$lang,
		)['translations'];
	}

	/**
	 * Return the effective translation catalog for an app.
	 *
	 * @return array{
	 *     translations: array<string, string|string[]>,
	 *     pluralForm: string
	 * }
	 */
	public function getTranslationCatalog(string $app, string $lang): array {
		$app = $app === '' ? 'core' : $app;

		$catalog = [
			'translations' => [],
			'pluralForm' => 'nplurals=2; plural=(n != 1);',
		];

		if (
			!$this->isSupportedLocale($lang)
			|| !preg_match('/\A[a-zA-Z0-9_-]+\z/', $app)
			|| !preg_match('/\A[a-zA-Z0-9_@-]+\z/', $lang)
			|| $app !== $this->appManager->cleanAppId($app)
		) {
			return $catalog;
		}

		if (isset($this->catalogs[$lang][$app])) {
			return $this->catalogs[$lang][$app];
		}

		$files = $this->getL10nFilesForApp($app, $lang);

		if ($files === []) {
			$baseLanguage = explode('_', $lang, 2)[0];

			if ($baseLanguage !== $lang) {
				$files = $this->getL10nFilesForApp(
					$app,
					$baseLanguage,
				);
			}
		}

		foreach ($files as $filename) {
			$content = file_get_contents($filename);
			$json = $content === false
				? null
				: json_decode($content, true);

			if (!is_array($json)) {
				$this->logger->warning(
					'Failed to load translation catalog: ' . $filename,
					['app' => 'l10n'],
				);
				continue;
			}

			if (is_array($json['translations'] ?? null)) {
				$catalog['translations'] = array_merge(
					$catalog['translations'],
					$json['translations'],
				);

				if (
					is_string($json['pluralForm'] ?? null)
					&& $json['pluralForm'] !== ''
				) {
					$catalog['pluralForm'] = $json['pluralForm'];
				}
			}
		}

		$overrides = $this->getOverrides($lang)[$app] ?? [];

		$catalog['translations'] = array_merge(
			$catalog['translations'],
			$overrides,
		);

		if (
			$overrides !== []
			&& isset($this->overridePluralForms[$lang][$app])
		) {
			$catalog['pluralForm'] = $this->overridePluralForms[$lang][$app];
		}

		return $this->catalogs[$lang][$app] = $catalog;
	}

	/**
	 * @param string $lang
	 * @return array<string, array<string, string|string[]>>
	 */
	public function getOverrides($lang): array {
		if (isset($this->overrides[$lang])) {
			return $this->overrides[$lang];
		}

		$overrides = [];

		// Resolve NMCTheme translation files locally.
		$l10nFilenames = $this->getL10nFilesForApp('nmctheme', $lang);

		if (!empty($l10nFilenames)) {
			$filename = $l10nFilenames[0];
			$content = file_get_contents($filename);
			$json = $content === false
				? null
				: json_decode($content, true);
			if (!\is_array($json)) {
				$jsonError = json_last_error() . '-' . json_last_error_msg();
				$this->logger->warning("Failed to load $filename - json error: $jsonError", ['app' => 'l10n']);
			} else {
				$overrides = $json;
			}
		}

		foreach ($overrides as $app => $appOverride) {
			if (is_array($appOverride) && isset($appOverride['translations']) && is_array($appOverride['translations'])) {
				$overrides[$app] = $appOverride['translations'];

				$pluralForm = $appOverride['pluralForm'] ?? null;

				if (is_string($pluralForm) && $pluralForm !== '') {
					$this->overridePluralForms[$lang][$app] = $pluralForm;
				}
			} else {
				$overrides[$app] = [];
			}
		}

		return $this->overrides[$lang] = $overrides;
	}

	/**
	 * @param string $app
	 * @param string|null $lang
	 * @param string|null $locale
	 * @return \OCP\IL10N
	 */
	#[\Override]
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

			if (!isset($this->instances[$lang][$app][$locale])) {
				$translations = $this->getTranslationsForApp($app, $lang);

				$this->instances[$lang][$app][$locale] = new L10N(
					$this,
					$app,
					$lang,
					$locale,
					$translations
				);
			}

			return $this->instances[$lang][$app][$locale];
		});
	}

	/**
	 * Check whether NMCTheme provides translations for an app and language.
	 */
	public function hasOverrides(string $app, string $lang): bool {
		if (!$this->isSupportedLocale($lang)) {
			return false;
		}

		return ($this->getOverrides($lang)[$app] ?? []) !== [];
	}

	#[\Override]
	public function findLanguage(?string $appId = null): string {
		$language = $this->filterLocale(
			$this->decoratedFactory->findLanguage($appId),
		);

		if ($appId === null || $appId === '' || $appId === 'core') {
			return $language;
		}

		$preferredLanguage = $this->filterLocale(
			$this->decoratedFactory->findLanguage('core'),
		);

		return $this->resolveOverrideLanguage(
			$appId,
			$language,
			$preferredLanguage,
		);
	}

	#[\Override]
	public function findGenericLanguage(?string $appId = null): string {
		$language = $this->filterLocale(
			$this->decoratedFactory->findGenericLanguage($appId),
		);

		if ($appId === null || $appId === '' || $appId === 'core') {
			return $language;
		}

		$preferredLanguage = $this->filterLocale(
			$this->decoratedFactory->findGenericLanguage('core'),
		);

		return $this->resolveOverrideLanguage(
			$appId,
			$language,
			$preferredLanguage,
		);
	}

	#[\Override]
	public function findLocale($lang = null) {
		return $this->filterLocale(
			$this->decoratedFactory->findLocale($lang) ?? 'en_US',
		);
	}

	#[\Override]
	public function findLanguageFromLocale(string $app = 'core', ?string $locale = null) {
		if ($locale === null) {
			return null;
		}

		if ($this->hasOverrides($app, $locale)) {
			return $locale;
		}

		$language = $this->decoratedFactory->findLanguageFromLocale($app, $locale);

		if ($language === $locale) {
			return $this->filterLocale($language);
		}

		$baseLanguage = explode('_', $locale, 2)[0];

		if ($this->hasOverrides($app, $baseLanguage)) {
			return $baseLanguage;
		}

		return $language === null ? null : $this->filterLocale($language);
	}

	#[\Override]
	public function findAvailableLanguages($app = null): array {
		$nativeLanguages = $this->decoratedFactory->findAvailableLanguages($app);

		$appId = $app === null || $app === '' ? 'core' : $app;

		return $this->filterLocales(
			array_values(
				array_unique(
					array_merge(
						$nativeLanguages,
						$this->getOverrideLanguages($appId),
					),
				),
			),
		);
	}

	#[\Override]
	public function findAvailableLocales() {
		$locales = $this->decoratedFactory->findAvailableLocales();

		if (empty($this->supported_locales)) {
			return $locales;
		}

		return array_values(
			array_filter(
				$locales,
				fn ($locale) => in_array(
					$locale['code'],
					$this->supported_locales,
					true,
				),
			),
		);
	}

	#[\Override]
	public function languageExists($app, $lang) {
		if (!$this->isSupportedLocale((string)$lang)) {
			return false;
		}

		$appId = $app === null || $app === '' ? 'core' : $app;

		return $this->hasOverrides($appId, $lang)
			|| $this->decoratedFactory->languageExists($app, $lang);
	}

	#[\Override]
	public function getLanguageDirection(string $language): string {
		return $this->decoratedFactory->getLanguageDirection($language);
	}

	#[\Override]
	public function localeExists($locale): bool {
		if (!$this->isSupportedLocale((string)$locale)) {
			return false;
		}

		return $this->decoratedFactory->localeExists($locale);
	}

	#[\Override]
	public function getLanguageIterator(?IUser $user = null): ILanguageIterator {
		return new LanguageIteratorDecorator(
			$this->decoratedFactory->getLanguageIterator($user),
			$this->supported_locales
		);
	}

	#[\Override]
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

	#[\Override]
	public function getUserLanguage(?IUser $user = null): string {
		return $this->filterLocale($this->decoratedFactory->getUserLanguage($user));
	}

	private function resolveOverrideLanguage(
		string $app,
		string $nativeLanguage,
		string $preferredLanguage,
	): string {
		if ($nativeLanguage === $preferredLanguage) {
			return $nativeLanguage;
		}

		if ($this->hasOverrides($app, $preferredLanguage)) {
			return $preferredLanguage;
		}

		$baseLanguage = explode('_', $preferredLanguage, 2)[0];

		if ($baseLanguage !== $preferredLanguage && $this->hasOverrides($app, $baseLanguage)) {
			return $baseLanguage;
		}

		return $nativeLanguage;
	}

	/**
	 * @return list<string>
	 */
	private function getOverrideLanguages(string $app): array {
		if ($this->overrideLanguages === null) {
			$this->overrideLanguages = [];
			$directory = $this->findL10nDir('nmctheme');

			$files = is_dir($directory) ? scandir($directory) : false;

			foreach ($files === false ? [] : $files as $file) {
				if (!preg_match('/\A([a-zA-Z0-9_@-]+)\.json\z/', $file, $matches)) {
					continue;
				}

				$lang = $matches[1];

				if (!$this->isSupportedLocale($lang)) {
					continue;
				}

				foreach ($this->getOverrides($lang) as $appId => $translations) {
					if ($translations !== []) {
						$this->overrideLanguages[$appId][] = $lang;
					}
				}
			}
		}

		return $this->overrideLanguages[$app] ?? [];
	}
}
