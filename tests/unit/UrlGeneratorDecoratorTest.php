<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests;

use OCA\NMCTheme\URLGeneratorDecorator;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class UrlGeneratorDecoratorTest extends TestCase {
	private IURLGenerator&MockObject $decorated;
	private URLGeneratorDecorator $urlGenerator;

	protected function setUp(): void {
		parent::setUp();

		$this->decorated = $this->createMock(IURLGenerator::class);
		$this->urlGenerator = new URLGeneratorDecorator($this->decorated);
	}

	public function dataImageOverrides(): array {
		return [
			'photos navigation icon' => [
				'photos',
				'photos.svg',
				'img/media/all-media.svg',
			],
			'files navigation icon' => [
				'files',
				'files.svg',
				'img/actions/folder.svg',
			],
			'favicon' => [
				'files',
				'favicon.ico',
				'img/favicon.ico',
			],
			'touch favicon' => [
				'theming',
				'favicon-touch.png',
				'img/favicon-touch.png',
			],
			'mask favicon' => [
				'theming',
				'favicon-mask.svg',
				'img/favicon-mask.svg',
			],
		];
	}

	/**
	 * @dataProvider dataImageOverrides
	 */
	public function testImageOverride(
		string $app,
		string $file,
		string $target,
	): void {
		$expected = '/customapps/nmctheme/' . $target;

		$this->decorated
			->expects(self::once())
			->method('linkTo')
			->with('nmctheme', $target)
			->willReturn($expected);

		$this->decorated
			->expects(self::never())
			->method('imagePath');

		$this->assertSame(
			$expected,
			$this->urlGenerator->imagePath($app, $file),
		);
	}

	public function dataUnchangedImages(): array {
		return [
			['core', 'favicon.svg'],
			['files', 'external.svg'],
			['photos', 'app.svg'],
			['other_app', 'files.svg'],
			['other_app', 'photos.svg'],
		];
	}

	/**
	 * @dataProvider dataUnchangedImages
	 */
	public function testUnchangedImage(string $app, string $file): void {
		$expected = "/apps/{$app}/img/{$file}";

		$this->decorated
			->expects(self::once())
			->method('imagePath')
			->with($app, $file)
			->willReturn($expected);

		$this->decorated
			->expects(self::never())
			->method('linkTo');

		$this->assertSame(
			$expected,
			$this->urlGenerator->imagePath($app, $file),
		);
	}

	public function testImageNotFoundExceptionIsPropagated(): void {
		$this->decorated
			->expects(self::once())
			->method('imagePath')
			->with('files', 'missing.svg')
			->willThrowException(new RuntimeException('Image not found'));

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Image not found');

		$this->urlGenerator->imagePath('files', 'missing.svg');
	}

	public function testTouchIconRouteOverride(): void {
		$arguments = ['app' => 'files'];
		$expected = '/index.php/apps/nmctheme/icon/files';

		$this->decorated
			->expects(self::once())
			->method('linkToRoute')
			->with('nmctheme.TouchIcon.getTouchIcon', $arguments)
			->willReturn($expected);

		$this->assertSame(
			$expected,
			$this->urlGenerator->linkToRoute(
				'theming.Icon.getTouchIcon',
				$arguments,
			),
		);
	}

	public function dataDelegatedMethods(): array {
		return [
			'route' => [
				'linkToRoute',
				['core.Preview.getPreview', ['fileId' => 42]],
				'/index.php/core/preview?fileId=42',
			],
			'absolute route' => [
				'linkToRouteAbsolute',
				['core.Preview.getPreview', ['fileId' => 42]],
				'https://example.com/index.php/core/preview?fileId=42',
			],
			'OCS route' => [
				'linkToOCSRouteAbsolute',
				['core.OCS.getCapabilities', []],
				'https://example.com/ocs/v2.php/cloud/capabilities',
			],
			'link to file' => [
				'linkTo',
				['files', 'example.php', ['id' => 42]],
				'/apps/files/example.php?id=42',
			],
			'absolute URL' => [
				'getAbsoluteURL',
				['/example'],
				'https://example.com/example',
			],
			'documentation' => [
				'linkToDocs',
				['user-files'],
				'https://docs.example.com/user-files',
			],
			'default page' => [
				'linkToDefaultPageUrl',
				[],
				'https://example.com/apps/files/',
			],
			'base URL' => [
				'getBaseUrl',
				[],
				'https://example.com/nextcloud',
			],
			'webroot' => [
				'getWebroot',
				[],
				'/nextcloud',
			],
			'remote DAV' => [
				'linkToRemote',
				['dav'],
				'https://example.com/remote.php/dav',
			],
			'logout URL' => [
				'getLogoutUrl',
				[],
				'https://example.com/logout',
			],
		];
	}

	/**
	 * @dataProvider dataDelegatedMethods
	 */
	public function testDelegation(
		string $method,
		array $arguments,
		string $expected,
	): void {
		$this->decorated
			->expects(self::once())
			->method($method)
			->with(...$arguments)
			->willReturn($expected);

		$this->assertSame(
			$expected,
			$this->urlGenerator->{$method}(...$arguments),
		);
	}
}
