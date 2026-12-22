<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests;

use OCA\NMCTheme\MimeIconProviderDecorator;
use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCP\App\IAppManager;
use OCP\Files\IMimeTypeDetector;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

class MimeIconProviderDecoratorTest extends TestCase {
	public function dataMimeIcons(): array {
		return [
			'exact icon' => [
				'nmc/custom',
				'nmc-custom.svg',
			],
			'category icon' => [
				'nmc/unavailable',
				'nmc.svg',
			],
			'resolved alias chain' => [
				'application/example',
				'nmc-custom.svg',
			],
			'unknown MIME type' => [
				'nmcunknown/unavailable',
				null,
			],
			'empty MIME type' => [
				'',
				null,
			],
		];
	}

	/**
	 * @dataProvider dataMimeIcons
	 */
	public function testMimeIconResolution(
		string $mime,
		?string $expectedFile,
	): void {
		$detector = $this->createMock(IMimeTypeDetector::class);

		$detector
			->method('getAllAliases')
			->willReturn([
				'application/intermediate' => 'nmc/custom',
				'application/example' => 'application/intermediate',
			]);

		$appManager = $this->createMock(IAppManager::class);

		$appManager
			->method('getAppPath')
			->with('nmctheme')
			->willReturn(dirname(__DIR__) . '/data/mimeicons');

		$urlGenerator = $this->createMock(IURLGenerator::class);

		$expectedUrl = null;

		if ($expectedFile !== null) {
			$relativeUrl = '/alternative-apps/nmctheme/img/filetypes/'
				. $expectedFile;

			$expectedUrl = 'https://example.test' . $relativeUrl;

			$urlGenerator
				->expects(self::once())
				->method('linkTo')
				->with('nmctheme', 'img/filetypes/' . $expectedFile)
				->willReturn($relativeUrl);

			$urlGenerator
				->expects(self::once())
				->method('getAbsoluteURL')
				->with($relativeUrl)
				->willReturn($expectedUrl);
		} else {
			$urlGenerator
				->expects(self::never())
				->method('linkTo');

			$urlGenerator
				->expects(self::never())
				->method('getAbsoluteURL');
		}

		$provider = new MimeIconProviderDecorator(
			new MimeTypeAliasResolver($detector),
			$appManager,
			$urlGenerator,
		);

		$this->assertSame(
			$expectedUrl,
			$provider->getMimeIconUrl($mime),
		);
	}
}
