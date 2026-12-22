<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Command;

use OCA\NMCTheme\Command\CacheBuster;
use OCA\Theming\ThemingDefaults;
use OCA\Theming\Util;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class CacheBusterTest extends TestCase {
	public function testDisplaysCurrentCacheBuster(): void {
		$theming = $this->createMock(ThemingDefaults::class);
		$util = $this->createMock(Util::class);

		$theming
			->expects(self::never())
			->method('increaseCacheBuster');

		$util
			->expects(self::once())
			->method('getCacheBuster')
			->willReturn('a1b2c3d4');

		$tester = new CommandTester(
			new CacheBuster($theming, $util),
		);

		$this->assertSame(
			Command::SUCCESS,
			$tester->execute([]),
		);

		$this->assertSame(
			"CacheBusterValue=a1b2c3d4\n",
			$tester->getDisplay(true),
		);
	}

	public function testIncreasesCacheBuster(): void {
		$theming = $this->createMock(ThemingDefaults::class);
		$util = $this->createMock(Util::class);

		$theming
			->expects(self::once())
			->method('increaseCacheBuster');

		$util
			->expects(self::exactly(2))
			->method('getCacheBuster')
			->willReturnOnConsecutiveCalls(
				'a1b2c3d4',
				'e5f6a7b8',
			);

		$tester = new CommandTester(
			new CacheBuster($theming, $util),
		);

		$this->assertSame(
			Command::SUCCESS,
			$tester->execute(['--bust' => null]),
		);

		$this->assertSame(
			"CacheBusterOldValue=a1b2c3d4\n"
				. "CacheBusterNewValue=e5f6a7b8\n",
			$tester->getDisplay(true),
		);
	}

	public function testFailedUpdateReturnsFailure(): void {
		$theming = $this->createMock(ThemingDefaults::class);
		$util = $this->createMock(Util::class);

		$util
			->expects(self::once())
			->method('getCacheBuster')
			->willReturn('a1b2c3d4');

		$theming
			->expects(self::once())
			->method('increaseCacheBuster')
			->willThrowException(
				new \RuntimeException('Cache update failed'),
			);

		$tester = new CommandTester(
			new CacheBuster($theming, $util),
		);

		$this->assertSame(
			Command::FAILURE,
			$tester->execute(['--bust' => null]),
		);

		$this->assertStringContainsString(
			'Error: Cache update failed',
			$tester->getDisplay(true),
		);
	}
}
