<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Service;

use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCP\Files\IMimeTypeDetector;
use PHPUnit\Framework\TestCase;

class MimeTypeAliasResolverTest extends TestCase {
	private function createResolver(array $aliases): MimeTypeAliasResolver {
		$detector = $this->createMock(IMimeTypeDetector::class);

		$detector
			->expects(self::once())
			->method('getAllAliases')
			->willReturn($aliases);

		return new MimeTypeAliasResolver($detector);
	}

	public function testResolvesChainsIndependentlyOfOrder(): void {
		$resolver = $this->createResolver([
			'application/second' => 'text',
			'application/first' => 'application/second',
		]);

		$this->assertSame(
			'text',
			$resolver->resolve('application/first'),
		);

		$this->assertSame(
			'text',
			$resolver->resolve('application/second'),
		);

		$this->assertSame(
			'image/png',
			$resolver->resolve('image/png'),
		);
	}

	public function testCyclicAliasesRetainOriginalMimeType(): void {
		$resolver = $this->createResolver([
			'application/first' => 'application/second',
			'application/second' => 'application/first',
		]);

		$this->assertSame(
			'application/first',
			$resolver->resolve('application/first'),
		);

		$this->assertSame(
			'application/second',
			$resolver->resolve('application/second'),
		);
	}

	public function testInvalidEntriesAreIgnored(): void {
		$resolver = $this->createResolver([
			'_comment' => 'A comment',
			'' => 'text',
			'application/empty' => '',
			'application/valid' => 'text',
		]);

		$this->assertSame(
			['application/valid' => 'text'],
			$resolver->getResolvedAliases(),
		);
	}
}
