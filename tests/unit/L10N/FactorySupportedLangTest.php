<?php

declare(strict_types=1);

/**
 * Copyright (c) 2016 Joas Schilling <nickvergessen@owncloud.com>
 * This file is licensed under the Affero General Public License version 3 or
 * later.
 * See the COPYING-README file.
 *
 * Tests for supported MagentaCLOUD languages and locales.
 */

namespace OCA\NMCTheme\Tests\L10N;

class FactorySupportedLangTest extends FactoryTestCase {
	private const SUPPORTED_LOCALES = ['de', 'de_DE', 'en', 'en_GB'];

	public function testUnsupportedTranslationsAreIgnored(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->assertSame([], $factory->getTranslationsForApp('example', 'fr'));
		$this->assertFalse($factory->hasOverrides('example', 'fr'));
	}

	public function testSupportedTranslationsAreRetained(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->assertSame(
			'NMC translation',
			$factory->getTranslationsForApp('example', 'de')['Shared'],
		);
	}

	public function testUnsupportedLanguageFallsBackToEnglish(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->decorated
			->method('findLanguage')
			->willReturn('fr');

		$this->assertSame('en', $factory->findLanguage());
	}

	public function testFindAvailableLanguagesFiltersUnsupportedLanguages(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->decorated
			->method('findAvailableLanguages')
			->with('example')
			->willReturn(['en', 'fr', 'de', 'de_DE']);

		$this->assertSame(
			['en', 'de', 'de_DE'],
			$factory->findAvailableLanguages('example'),
		);
	}

	public function testLanguageExistsRejectsUnsupportedLanguage(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->decorated
			->expects(self::never())
			->method('languageExists');

		$this->assertFalse($factory->languageExists('example', 'fr'));
	}

	public function testFindAvailableLocalesFiltersUnsupportedLocales(): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->decorated
			->method('findAvailableLocales')
			->willReturn([
				['code' => 'en'],
				['code' => 'fr'],
				['code' => 'de_DE'],
			]);

		$this->assertSame(
			['en', 'de_DE'],
			array_column($factory->findAvailableLocales(), 'code'),
		);
	}

	public function dataLanguageFromLocale(): array {
		return [
			'en_US' => ['en_US', 'en', 'en'],
			'en_UK' => ['en_UK', 'en', 'en'],
			'de_DE' => ['de_DE', 'de_DE', 'de_DE'],
			'de_AT' => ['de_AT', 'de', 'de'],
			'es_EC' => ['es_EC', 'es_EC', 'en'],
			'fi_FI' => ['fi_FI', 'fi', 'en'],
			'zh_CN' => ['zh_CN', 'zh_CN', 'en'],
		];
	}

	/**
	 * @dataProvider dataLanguageFromLocale
	 */
	public function testFindLanguageFromLocale(
		string $locale,
		string $nativeLanguage,
		string $expected,
	): void {
		$factory = $this->createFactory(self::SUPPORTED_LOCALES);

		$this->decorated
			->expects(self::once())
			->method('findLanguageFromLocale')
			->with('lib', $locale)
			->willReturn($nativeLanguage);

		$this->assertSame(
			$expected,
			$factory->findLanguageFromLocale('lib', $locale),
		);
	}

	public function testEnglishFallbackIsAlwaysAvailable(): void {
		$factory = $this->createFactory(['de']);

		$this->decorated
			->method('findAvailableLanguages')
			->with('example')
			->willReturn(['en', 'de', 'en_GB', 'fr']);

		$this->assertSame(
			['en', 'de', 'en_GB'],
			$factory->findAvailableLanguages('example'),
		);

		$this->assertSame(
			'Monthly Status Report',
			$factory->getTranslationsForApp(
				'monthly_status_email',
				'en',
			)['Monthly Status Email'],
		);
	}
}
