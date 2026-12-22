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
			->expects(self::once())
			->method('findLanguage')
			->with('example')
			->willReturn('de');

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
}
