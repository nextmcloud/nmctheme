<?php

declare(strict_types=1);

/**
 * Copyright (c) 2016 Joas Schilling <nickvergessen@owncloud.com>
 * This file is licensed under the Affero General Public License version 3 or
 * later.
 * See the COPYING-README file.
 *
 * Tests for MagentaCLOUD-specific translation behavior.
 */

namespace OCA\NMCTheme\Tests\L10N;

use OCP\IL10N;

class FactoryTest extends FactoryTestCase {
	public function testThemeOverridesOriginalTranslations(): void {
		$factory = $this->createFactory();

		$this->assertSame(
			[
				'Shared' => 'NMC translation',
				'Base only' => 'Original only',
				'Theme only' => 'NMC only',
			],
			$factory->getTranslationsForApp('example', 'de'),
		);
	}

	public function testThemeOnlyTranslations(): void {
		$factory = $this->createFactory();

		$this->assertSame(
			[
				'Monthly Status Email' => 'Monatlicher Statusbericht',
			],
			$factory->getTranslationsForApp('monthly_status_email', 'de'),
		);
	}

	public function testEnglishThemeOnlyTranslations(): void {
		$factory = $this->createFactory();

		$this->assertSame(
			[
				'Monthly Status Email' => 'Monthly Status Report',
			],
			$factory->getTranslationsForApp('monthly_status_email', 'en'),
		);
	}

	public function testHasOverrides(): void {
		$factory = $this->createFactory();

		$this->assertTrue($factory->hasOverrides('example', 'de'));
		$this->assertTrue($factory->hasOverrides('monthly_status_email', 'de'));
		$this->assertFalse($factory->hasOverrides('example', 'en'));
		$this->assertFalse($factory->hasOverrides('untranslated', 'de'));
	}

	public function testFindLanguageForAppWithThemeOnlyTranslations(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguage')
			->willReturnMap([
				['monthly_status_email', 'en'],
				['core', 'de'],
			]);

		$this->decorated
			->method('findAvailableLanguages')
			->with('monthly_status_email')
			->willReturn(['en']);

		$this->assertSame(
			'de',
			$factory->findLanguage('monthly_status_email'),
		);
	}

	public function testFindLanguagePreservesNativeLanguage(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguage')
			->willReturnMap([
				['example', 'de'],
				['core', 'de'],
			]);

		$this->assertSame('de', $factory->findLanguage('example'));
	}

	public function testFindLanguageWithoutOverrides(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguage')
			->willReturnMap([
				['untranslated', 'en'],
				['core', 'de'],
			]);

		$this->decorated
			->method('findAvailableLanguages')
			->with('untranslated')
			->willReturn(['en']);

		$this->assertSame('en', $factory->findLanguage('untranslated'));
	}

	public function testGetTranslationWithExplicitLanguageAndLocale(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('languageExists')
			->willReturn(true);

		$this->decorated
			->method('localeExists')
			->willReturn(true);

		$l10n = $factory->get('example', 'de', 'de_DE');

		$this->assertInstanceOf(IL10N::class, $l10n);
		$this->assertSame('de', $l10n->getLanguageCode());
		$this->assertSame('de_DE', $l10n->getLocaleCode());
		$this->assertSame('NMC translation', (string)$l10n->t('Shared'));
		$this->assertSame('Original only', (string)$l10n->t('Base only'));
	}

	public function testLocaleIsIncludedInInstanceCache(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('languageExists')
			->willReturn(true);

		$this->decorated
			->method('localeExists')
			->willReturn(true);

		$german = $factory->get('example', 'de', 'de_DE');
		$austrian = $factory->get('example', 'de', 'de_AT');

		$this->assertSame('de_DE', $german->getLocaleCode());
		$this->assertSame('de_AT', $austrian->getLocaleCode());

		$this->assertSame('de_DE', $german->getLocaleCode());
	}

	public function testAvailableLocalesWithoutRestrictions(): void {
		$factory = $this->createFactory();

		$locales = [
			['code' => 'en_US'],
			['code' => 'de_DE'],
			['code' => 'fr_FR'],
		];

		$this->decorated
			->method('findAvailableLocales')
			->willReturn($locales);

		$this->assertSame($locales, $factory->findAvailableLocales());
	}

	public function testFindLanguageFromLocaleWithoutMatch(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguageFromLocale')
			->with('example', 'unknown_LOCALE')
			->willReturn(null);

		$this->assertNull(
			$factory->findLanguageFromLocale('example', 'unknown_LOCALE'),
		);
	}

	public function testFindLanguageFromLocaleWithoutLocale(): void {
		$factory = $this->createFactory();

		$this->decorated->expects(self::never())
			->method('findLanguageFromLocale');

		$this->assertNull($factory->findLanguageFromLocale('example', null));
	}

	public function testThemeOnlyLanguageIsAvailable(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findAvailableLanguages')
			->with('monthly_status_email')
			->willReturn(['en']);

		$this->assertTrue(
			$factory->languageExists('monthly_status_email', 'de'),
		);

		$this->assertEqualsCanonicalizing(
			['en', 'de'],
			$factory->findAvailableLanguages('monthly_status_email'),
		);
	}

	public function testExplicitThemeOnlyLanguageIsRetained(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('localeExists')
			->willReturn(true);

		$l10n = $factory->get(
			'monthly_status_email',
			'de',
			'de_DE',
		);

		$this->assertSame('de', $l10n->getLanguageCode());

		$this->assertSame(
			'Monatlicher Statusbericht',
			$l10n->t('Monthly Status Email'),
		);
	}

	public function testOverrideLanguageIsPreferredWhenNativeLanguageDiffers(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguage')
			->willReturnMap([
				['example', 'fr'],
				['core', 'de'],
			]);

		$this->assertSame('de', $factory->findLanguage('example'));
	}

	public function testGenericLanguageUsesThemeOverrides(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findGenericLanguage')
			->willReturnMap([
				['monthly_status_email', 'en'],
				['core', 'de'],
			]);

		$this->assertSame(
			'de',
			$factory->findGenericLanguage('monthly_status_email'),
		);
	}

	public function testRegionalOverridePreservesBaseTranslations(): void {
		$factory = $this->createFactory();

		$this->assertSame(
			[
				'Shared' => 'NMC regional translation',
				'Base only' => 'Original only',
			],
			$factory->getTranslationsForApp('example', 'de_DE'),
		);
	}

	public function testFindLanguageFromLocaleUsesGenericThemeLanguage(): void {
		$factory = $this->createFactory();

		$this->decorated
			->method('findLanguageFromLocale')
			->with('monthly_status_email', 'de_DE')
			->willReturn(null);

		$this->assertSame(
			'de',
			$factory->findLanguageFromLocale(
				'monthly_status_email',
				'de_DE',
			),
		);
	}

	public function testTranslationCatalogMergesOverrides(): void {
		$factory = $this->createFactory();

		$catalog = $factory->getTranslationCatalog('example', 'de');

		$this->assertSame(
			[
				'Shared' => 'NMC translation',
				'Base only' => 'Original only',
				'Theme only' => 'NMC only',
			],
			$catalog['translations'],
		);

		$this->assertSame(
			'nplurals=2; plural=(n != 1);',
			$catalog['pluralForm'],
		);
	}

	public function testNativePluralFormIsPreserved(): void {
		$factory = $this->createFactory();

		$catalog = $factory->getTranslationCatalog('example', 'ja');

		$this->assertSame(
			'Japanese translation',
			$catalog['translations']['Shared'],
		);

		$this->assertSame(
			'nplurals=1; plural=0;',
			$catalog['pluralForm'],
		);
	}

	public function testThemeOnlyCatalogProvidesPluralForm(): void {
		$factory = $this->createFactory();

		$catalog = $factory->getTranslationCatalog('example', 'fr');

		$this->assertSame(
			'French theme translation',
			$catalog['translations']['Shared'],
		);

		$this->assertSame(
			'nplurals=2; plural=(n > 1);',
			$catalog['pluralForm'],
		);
	}

	public function testJavaScriptUsesCatalogPluralForm(): void {
		$factory = $this->createFactory();

		$controller = new \OCA\NMCTheme\Controller\L10NAppendController(
			$this->createMock(\OCP\IRequest::class),
			$factory,
		);

		$response = $controller->getTranslations('example', 'fr');

		$javascript = $response->render();
		$prefix = 'OC.L10N.register(';

		$this->assertStringStartsWith($prefix, $javascript);
		$this->assertStringEndsWith(');', $javascript);

		$arguments = json_decode(
			'[' . substr($javascript, strlen($prefix), -2) . ']',
			true,
			512,
			JSON_THROW_ON_ERROR,
		);

		$this->assertSame(
			[
				'example',
				['Shared' => 'French theme translation'],
				'nplurals=2; plural=(n > 1);',
			],
			$arguments,
		);
	}

	public function testJavaScriptDoesNotExposeUnsupportedLanguage(): void {
		$factory = $this->createFactory(['de']);

		$controller = new \OCA\NMCTheme\Controller\L10NAppendController(
			$this->createMock(\OCP\IRequest::class),
			$factory,
		);

		$response = $controller->getTranslations('example', 'fr');

		$this->assertSame('', $response->render());
	}

	public function testInvalidCatalogIdentifiersAreRejected(): void {
		$factory = $this->createFactory();

		$this->assertSame(
			[],
			$factory->getTranslationCatalog('../example', 'de')['translations'],
		);

		$this->assertSame(
			[],
			$factory->getTranslationCatalog('example', '../de')['translations'],
		);
	}

	public function testMalformedNativeCatalogIsIgnored(): void {
		$logger = $this->createMock(\Psr\Log\LoggerInterface::class);

		$logger
			->expects(self::once())
			->method('warning')
			->with(
				self::stringContains('xx_invalid_native.json'),
				self::anything(),
			);

		$factory = $this->createFactory(null, $logger);

		$this->assertSame(
			[],
			$factory->getTranslationCatalog(
				'example',
				'xx_invalid_native',
			)['translations'],
		);

		$this->assertSame(
			[],
			$factory->getTranslationCatalog(
				'example',
				'xx_invalid_native',
			)['translations'],
		);
	}

	public function testMalformedThemeCatalogIsIgnored(): void {
		$logger = $this->createMock(\Psr\Log\LoggerInterface::class);

		$logger
			->expects(self::once())
			->method('warning')
			->with(
				self::stringContains('xx_invalid_theme.json'),
				self::anything(),
			);

		$factory = $this->createFactory(null, $logger);

		$this->assertSame(
			[],
			$factory->getOverrides('xx_invalid_theme'),
		);

		$this->assertSame(
			[],
			$factory->getOverrides('xx_invalid_theme'),
		);
	}
}
