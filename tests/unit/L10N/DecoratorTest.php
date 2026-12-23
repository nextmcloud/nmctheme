<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * These tests check the themeing override/extend translation functionality
 * AND for missing translation translations
 *
 * The app registration must be run for the test, so make sure the app is
 * activated in phpunit bootstrap.php.
 *
 */

namespace OCA\NMCTheme\Test\L10N;

use OCA\NMCTheme\Controller\L10NAppendController;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCP\App\IAppManager;
use OCP\AppFramework\App;
use OCP\IConfig;
use OCP\IRequest;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

class DecoratorTest extends TestCase {

	protected App $app;
	protected IAppManager $appMgr;
	protected FactoryDecorator $nmcFactory;

	/** @var string[] */
	protected array $langFiles;

	/** @var string */
	protected string $l10nPath;

	/** @var string[] */
	protected array $longLangs;
	/** @var string[] */
	protected array $shortLangs;
	/** @var string[] */
	protected array $languages;

	protected function setUp(): void {
		parent::setUp();

		$this->app = new App('nmctheme');
		$this->appMgr = $this->app->getContainer()->get(IAppManager::class);
		$this->l10nPath = $this->appMgr->getAppPath('nmctheme') . '/l10n/';

		$files = scandir($this->l10nPath);
		$this->langFiles = array_values(array_filter($files, function ($filename) {
			return (strpos($filename, '.json') != false);
		}));
		$this->longLangs = array_values(array_map(function ($filename) {
			return substr($filename, 0, strpos($filename, '.json'));
		}, $this->langFiles));

		$this->shortLangs = array_values(array_map(function ($longlang) {
			$pos = strpos($longlang, '_');
			if ($pos == false) {
				return $longlang;
			} else {
				return substr($longlang, 0, $pos);
			}
		}, $this->longLangs));

		$this->languages = array_unique(array_merge($this->shortLangs, $this->longLangs));

		$nmcFactory = $this->app->getContainer()->get(IFactory::class);
		$this->assertInstanceOf(FactoryDecorator::class, $nmcFactory);
		$this->nmcFactory = $nmcFactory;
	}

	/**
	 * Check the readability of the translation files
	 */
	public function testJsonLoad(): void {
		foreach ($this->langFiles as $filename) {
			$json = json_decode(file_get_contents($this->l10nPath . '/' . $filename), true);
			$lastErr = json_last_error();
			$this->assertEquals(0, $lastErr, 'json problem: ' . $lastErr . '-' . json_last_error_msg());
		}
	}

	/**
	 * Iterate over all translations
	 */
	public function testAllOverrides(): void {
		$config = $this->createMock(IConfig::class);

		$config
			->method('getSystemValue')
			->willReturnCallback(
				static fn ($key, $default = null) => $default,
			);

		$config
			->method('getSystemValueString')
			->willReturnCallback(
				static fn ($key, $default = '') => $default,
			);

		$factory = new FactoryDecorator(
			$config,
			$this->nmcFactory->getDecorated(),
			$this->appMgr,
			\OC::$SERVERROOT,
			new \Psr\Log\NullLogger(),
		);

		foreach ($this->langFiles as $filename) {
			$lang = pathinfo($filename, PATHINFO_FILENAME);

			$catalog = json_decode(
				file_get_contents($this->l10nPath . $filename),
				true,
				512,
				JSON_THROW_ON_ERROR,
			);

			foreach ($catalog as $app => $section) {
				$translations = $factory->getTranslationsForApp($app, $lang);

				foreach ($section['translations'] as $key => $expected) {
					$this->assertArrayHasKey(
						$key,
						$translations,
						"Missing override: {$lang}/{$app}/{$key}",
					);

					$this->assertSame(
						$expected,
						$translations[$key],
						"Incorrect override: {$lang}/{$app}/{$key}",
					);
				}
			}
		}
	}

	/**
	 * Regional variants must have matching override keys.
	 * NMC-managed translations must be complete across languages.
	 * Other app overrides may be language-specific.
	 */
	public function testMissingTranslations(): void {
		$catalogs = [];

		foreach ($this->longLangs as $lang) {
			$catalogs[$lang] = $this->nmcFactory->getOverrides($lang);

			$this->assertNotEmpty(
				$catalogs[$lang],
				"Missing translation catalog: {$lang}",
			);
		}

		foreach ([['de', 'de_DE'], ['en', 'en_GB']] as [$base, $variant]) {
			$this->assertArrayHasKey($base, $catalogs);
			$this->assertArrayHasKey($variant, $catalogs);

			$this->assertEqualsCanonicalizing(
				array_keys($catalogs[$base]),
				array_keys($catalogs[$variant]),
				"App sections differ: {$base}/{$variant}",
			);

			foreach ($catalogs[$base] as $app => $translations) {
				$this->assertEqualsCanonicalizing(
					array_keys($translations),
					array_keys($catalogs[$variant][$app]),
					"Translation keys differ: {$base}/{$variant}/{$app}",
				);
			}
		}

		foreach (['nmctheme', 'monthly_status_email'] as $app) {
			$expectedKeys = array_keys($catalogs['de'][$app]);

			foreach ($catalogs as $lang => $translations) {
				$this->assertArrayHasKey($app, $translations);

				$this->assertEqualsCanonicalizing(
					$expectedKeys,
					array_keys($translations[$app]),
					"Missing NMC translation keys: {$lang}/{$app}",
				);
			}
		}
	}

	public function testL10NAppendControllerCreate() {
		new L10NAppendController(
			$this->app->getContainer()->get(IRequest::class),
			$this->app->getContainer()->get(FactoryDecorator::class)
		);
	}
}
