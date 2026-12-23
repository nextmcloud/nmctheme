<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Service;

use OCA\NMCTheme\Service\TemplateAssetsService;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

class TemplateAssetsServiceTest extends TestCase {
	public function testStylesheetOrderAndCacheBuster(): void {
		$urlGenerator = $this->createMock(IURLGenerator::class);

		$urlGenerator
			->expects(self::exactly(4))
			->method('linkTo')
			->with('nmctheme', self::isType('string'))
			->willReturnCallback(
				static fn (string $app, string $file): string
					=> '/nextcloud/customapps/' . $app . '/' . $file,
			);

		$assets = new TemplateAssetsService($urlGenerator);

		$prefix = '/nextcloud/customapps/nmctheme/css/';

		$this->assertSame(
			[
				[
					'rel' => 'stylesheet',
					'href' => $prefix . 'telekom-design-tokens.ods.css?nmcv=a1b2c3d4',
				],
				[
					'rel' => 'stylesheet',
					'href' => $prefix . 'nmcdefault.css?nmcv=a1b2c3d4',
				],
				[
					'rel' => 'stylesheet',
					'href' => $prefix . 'nmcstyle.css?nmcv=a1b2c3d4',
				],
				[
					'rel' => 'stylesheet',
					'href' => $prefix . 'icons.css?nmcv=a1b2c3d4',
				],
			],
			$assets->getStylesheetHeaders('a1b2c3d4'),
		);
	}

	public function testComponentStylesheetsAreIncludedWhenRequested(): void {
		$urlGenerator = $this->createMock(\OCP\IURLGenerator::class);

		$urlGenerator
			->method('linkTo')
			->willReturnCallback(
				static fn (string $app, string $file): string
					=> '/customapps/' . $app . '/' . $file,
			);

		$service = new \OCA\NMCTheme\Service\TemplateAssetsService($urlGenerator);

		$headers = $service->getStylesheetHeaders(
			'12345',
			includeComponentStyles: true,
		);

		$this->assertSame(
			[
				'/customapps/nmctheme/css/telekom-design-tokens.ods.css?nmcv=12345',
				'/customapps/nmctheme/css/nmcdefault.css?nmcv=12345',
				'/customapps/nmctheme/css/nmcstyle.css?nmcv=12345',
				'/customapps/nmctheme/css/icons.css?nmcv=12345',
				'/customapps/nmctheme/css/nmctheme-skipactions.css?nmcv=12345',
				'/customapps/nmctheme/css/nmctheme-filessettings.css?nmcv=12345',
			],
			array_column($headers, 'href'),
		);

		$this->assertSame(
			array_fill(0, 6, 'stylesheet'),
			array_column($headers, 'rel'),
		);

		$this->assertCount(
			4,
			$service->getStylesheetHeaders('12345'),
		);
	}
}
