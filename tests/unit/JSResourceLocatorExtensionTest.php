<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests;

use OC\Template\JSCombiner;
use OCA\NMCTheme\JSResourceLocatorExtension;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class JSResourceLocatorExtensionTest extends TestCase {
	private FactoryDecorator&MockObject $factory;
	private IURLGenerator&MockObject $urlGenerator;

	private JSResourceLocatorExtension $locator;
	private string $appPath;

	protected function setUp(): void {
		parent::setUp();

		$this->appPath = dirname(__DIR__) . '/data/factory/apps/example';

		$config = $this->createMock(IConfig::class);
		$appManager = $this->createMock(IAppManager::class);

		$appManager
			->method('getAppPath')
			->with('example')
			->willReturn($this->appPath);

		$appManager
			->method('getAppWebPath')
			->with('example')
			->willReturn('/customapps/example');

		$this->factory = $this->createMock(FactoryDecorator::class);
		$this->urlGenerator = $this->createMock(IURLGenerator::class);

		$this->locator = new JSResourceLocatorExtension(
			new NullLogger(),
			$config,
			$this->createMock(JSCombiner::class),
			$appManager,
			$this->factory,
			$this->urlGenerator,
		);
	}

	public function dataTranslationRoutes(): array {
		return [
			'standard installation' => [
				'/index.php/apps/nmctheme/lang',
			],
			'subdirectory installation' => [
				'/nextcloud/index.php/apps/nmctheme/lang',
			],
			'URL rewriting' => [
				'/nextcloud/apps/nmctheme/lang',
			],
		];
	}

	/**
	 * @dataProvider dataTranslationRoutes
	 */
	public function testThemeTranslationRoute(string $prefix): void {
		$this->factory
			->expects(self::once())
			->method('getTranslationCatalog')
			->with('example', 'de')
			->willReturn([
				'translations' => [
					'Shared' => 'NMC translation',
				],
				'pluralForm' => 'nplurals=2; plural=(n != 1);',
			]);

		$this->urlGenerator
			->expects(self::once())
			->method('linkToRoute')
			->with(
				'nmctheme.L10NAppend.getTranslations',
				[
					'app' => 'example',
					'lang' => 'de',
				],
			)
			->willReturn($prefix . '/example/l10n/de.js');

		$this->locator->doFind('example/l10n/de');

		$this->assertSame(
			[
				[
					\OC::$SERVERROOT,
					$prefix,
					'example/l10n/de.js',
				],
			],
			$this->locator->getResources(),
		);
	}

	public function testEmptyCatalogFallsBackToNativeResource(): void {
		$this->factory
			->expects(self::once())
			->method('getTranslationCatalog')
			->with('example', 'zz')
			->willReturn([
				'translations' => [],
				'pluralForm' => 'nplurals=2; plural=(n != 1);',
			]);

		$this->urlGenerator
			->expects(self::never())
			->method('linkToRoute');

		$this->locator->doFind('example/l10n/zz');

		$this->assertSame(
			[
				[
					realpath(dirname($this->appPath)),
					'/customapps',
					'example/l10n/zz.js',
				],
			],
			$this->locator->getResources(),
		);
	}

	public function testRegularJavaScriptIsHandledByCore(): void {
		$this->factory
			->expects(self::never())
			->method('getTranslationCatalog');

		$this->urlGenerator
			->expects(self::never())
			->method('linkToRoute');

		$this->locator->doFind('example/js/example');

		$this->assertSame(
			[
				[
					realpath(dirname($this->appPath)),
					'/customapps',
					'example/js/example.js',
				],
			],
			$this->locator->getResources(),
		);
	}
}
