<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\L10N;

use OC\L10N\Factory;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCP\App\IAppManager;
use OCP\IConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

abstract class FactoryTestCase extends TestCase {
	protected IConfig&MockObject $config;
	protected Factory&MockObject $decorated;
	protected IAppManager&MockObject $appManager;

	protected function createFactory(
		?array $supportedLocales = null,
		?LoggerInterface $logger = null,
	): FactoryDecorator {
		$serverRoot = dirname(__DIR__, 2) . '/data/factory';

		$this->config = $this->createMock(IConfig::class);
		$this->decorated = $this->createMock(Factory::class);
		$this->appManager = $this->createMock(IAppManager::class);

		$this->config
			->method('getSystemValue')
			->willReturnCallback(
				static function ($key, $default = null) use ($supportedLocales) {
					if ($key === 'nmc_supported_locales' && $supportedLocales !== null) {
						return $supportedLocales;
					}

					return $default;
				},
			);

		$this->config
			->method('getSystemValueString')
			->willReturnCallback(
				static fn ($key, $default = '') => $default,
			);

		$this->appManager
			->method('cleanAppId')
			->willReturnArgument(0);

		$this->appManager
			->method('getAppPath')
			->willReturnCallback(
				static fn ($app) => $serverRoot . '/apps/' . $app,
			);

		return new FactoryDecorator(
			$this->config,
			$this->decorated,
			$this->appManager,
			$serverRoot,
			$logger ?? new \Psr\Log\NullLogger(),
		);
	}
}
