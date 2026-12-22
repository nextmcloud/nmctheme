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
}
