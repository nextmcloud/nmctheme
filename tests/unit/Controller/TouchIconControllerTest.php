<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Controller;

use OCA\NMCTheme\Controller\TouchIconController;
use OCP\App\IAppManager;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class TouchIconControllerTest extends TestCase {
	private function createController(string $appPath): TouchIconController {
		$appManager = $this->createMock(IAppManager::class);

		$appManager
			->expects(self::once())
			->method('getAppPath')
			->with('nmctheme')
			->willReturn($appPath);

		return new TouchIconController(
			$this->createMock(IRequest::class),
			$appManager,
		);
	}

	public function dataRequestedApps(): array {
		return [
			'core' => ['core'],
			'files' => ['files'],
			'photos' => ['photos'],
			'unknown app' => ['unknown_app'],
		];
	}

	/**
	 * @dataProvider dataRequestedApps
	 */
	public function testReturnsMagentaCloudTouchIcon(string $app): void {
		$appPath = dirname(__DIR__, 3);

		$controller = $this->createController($appPath);

		$response = $controller->getTouchIcon($app);

		$this->assertSame(
			Http::STATUS_OK,
			$response->getStatus(),
		);

		$this->assertSame(
			file_get_contents($appPath . '/img/favicon-touch.png'),
			$response->render(),
		);

		$headers = array_change_key_case(
			$response->getHeaders(),
			CASE_LOWER,
		);

		$this->assertSame(
			'image/png',
			$headers['content-type'],
		);
	}

	public function testMissingIconReturnsNotFound(): void {
		$appPath = dirname(__DIR__, 3)
			. '/tests/data/factory/apps/example';

		$controller = $this->createController($appPath);

		$response = $controller->getTouchIcon();

		$this->assertSame(
			Http::STATUS_NOT_FOUND,
			$response->getStatus(),
		);

		$this->assertSame('', $response->render());
	}
}
