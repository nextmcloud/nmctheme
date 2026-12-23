<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Controller;

use OCA\NMCTheme\Controller\MimeIconController;
use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCP\App\IAppManager;
use OCP\AppFramework\Http;
use OCP\Files\IMimeTypeDetector;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class MimeIconControllerTest extends TestCase {
	private function createController(string $appPath, array $aliases = []): MimeIconController {
		$appManager = $this->createMock(IAppManager::class);

		$appManager
			->method('getAppPath')
			->with('nmctheme')
			->willReturn($appPath);

		$detector = $this->createMock(IMimeTypeDetector::class);

		$detector
			->method('getAllAliases')
			->willReturn($aliases);

		return new MimeIconController(
			$this->createMock(IRequest::class),
			new MimeTypeAliasResolver($detector),
			$appManager,
			new NullLogger(),
		);
	}

	private function getFixturePath(): string {
		return dirname(__DIR__, 2) . '/data/mimeicons';
	}

	public function dataThemeIcons(): array {
		return [
			'exact icon' => [
				'nmc-custom',
				'nmc-custom.svg',
			],
			'category fallback' => [
				'nmc-unavailable',
				'nmc.svg',
			],
			'unknown icon fallback' => [
				'nmcunknown-unavailable',
				'unknown-file.svg',
			],
		];
	}

	/**
	 * @dataProvider dataThemeIcons
	 */
	public function testThemeIconResolution(
		string $icon,
		string $expectedFile,
	): void {
		$path = $this->getFixturePath();
		$controller = $this->createController($path);

		$response = $controller->getMimeIcon($icon);

		$this->assertSame(
			Http::STATUS_OK,
			$response->getStatus(),
		);

		$this->assertSame(
			file_get_contents($path . '/img/filetypes/' . $expectedFile),
			$response->render(),
		);

		$headers = array_change_key_case(
			$response->getHeaders(),
			CASE_LOWER,
		);

		$this->assertSame(
			'image/svg+xml',
			$headers['content-type'],
		);
	}

	public function testCoreIconFallback(): void {
		$controller = $this->createController(
			$this->getFixturePath(),
		);

		$response = $controller->getMimeIcon('folder');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());

		$this->assertSame(
			file_get_contents(
				\OC::$SERVERROOT . '/core/img/filetypes/folder.svg',
			),
			$response->render(),
		);
	}

	public function testMissingFallbackReturnsNotFound(): void {
		$controller = $this->createController(
			$this->getFixturePath() . '/missing',
		);

		$response = $controller->getMimeIcon(
			'nmcunknown-unavailable',
		);

		$this->assertSame(
			Http::STATUS_NOT_FOUND,
			$response->getStatus(),
		);

		$this->assertSame('', $response->render());
	}

	public function testInvalidIconNameReturnsNotFound(): void {
		$controller = $this->createController(
			$this->getFixturePath(),
		);

		$response = $controller->getMimeIcon('../favicon');

		$this->assertSame(
			Http::STATUS_NOT_FOUND,
			$response->getStatus(),
		);

		$this->assertSame('', $response->render());
	}

	public function testMimeTypeListResolvesAliases(): void {
		$controller = $this->createController(
			$this->getFixturePath(),
			[
				'_comment' => 'A comment',
				'application/second' => 'nmc/custom',
				'application/first' => 'application/second',
			],
		);

		$response = $controller->getMimeTypeList();

		$javascript = $response->render();
		$prefix = 'OC.MimeTypeList=';

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertStringStartsWith($prefix, $javascript);
		$this->assertStringEndsWith(';', $javascript);

		$payload = json_decode(
			substr($javascript, strlen($prefix), -1),
			true,
			512,
			JSON_THROW_ON_ERROR,
		);

		$this->assertSame(
			[
				'application/first' => 'nmc/custom',
				'application/second' => 'nmc/custom',
			],
			$payload['aliases'],
		);

		$this->assertContains('nmc-custom', $payload['files']);
		$this->assertContains('folder', $payload['files']);
		$this->assertSame([], $payload['themes']);

		$this->assertCount(
			count(array_unique($payload['files'])),
			$payload['files'],
		);
	}

	public function testEmptyAliasesAreSerializedAsObject(): void {
		$controller = $this->createController(
			$this->getFixturePath(),
		);

		$this->assertStringContainsString(
			'"aliases": {}',
			$controller->getMimeTypeList()->render(),
		);
	}
}
