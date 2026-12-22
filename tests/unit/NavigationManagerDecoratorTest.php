<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests;

use OCA\NMCTheme\NavigationManagerDecorator;
use OCP\IConfig;
use OCP\INavigationManager;
use OCP\IUser;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class NavigationManagerDecoratorTest extends TestCase {
	private IConfig&MockObject $config;
	private INavigationManager&MockObject $decorated;
	private NavigationManagerDecorator $navigation;

	protected function setUp(): void {
		parent::setUp();

		$this->config = $this->createMock(IConfig::class);
		$this->decorated = $this->createMock(INavigationManager::class);

		$this->navigation = new NavigationManagerDecorator(
			$this->config,
			$this->decorated,
		);
	}

	public function testDisabledSettingsEntriesAreRemoved(): void {
		$entries = [
			'profile' => ['type' => 'settings'],
			'admin' => ['type' => 'settings'],
		];

		$this->decorated
			->expects(self::once())
			->method('getAll')
			->with(INavigationManager::TYPE_SETTINGS)
			->willReturn($entries);

		$this->config
			->expects(self::once())
			->method('getSystemValue')
			->with('nmc_deactivate_user_menu_entry', [])
			->willReturn(['admin', 'unknown']);

		$this->assertSame(
			['profile' => $entries['profile']],
			$this->navigation->getAll(INavigationManager::TYPE_SETTINGS),
		);
	}

	public function testAllEntriesOnlyFiltersSettings(): void {
		$entries = [
			'files' => ['type' => 'link'],
			'admin' => ['type' => 'settings'],
			'profile' => ['type' => 'settings'],
			'new' => ['type' => 'action'],
			'help' => ['type' => 'guest'],
		];

		$this->decorated
			->method('getAll')
			->with(INavigationManager::TYPE_ALL)
			->willReturn($entries);

		$this->config
			->method('getSystemValue')
			->willReturn(['files', 'admin', 'new', 'help']);

		$expected = $entries;
		unset($expected['admin']);

		$this->assertSame(
			$expected,
			$this->navigation->getAll(INavigationManager::TYPE_ALL),
		);
	}

	public function dataUnmodifiedTypes(): array {
		return [
			'apps' => [INavigationManager::TYPE_APPS],
			'actions' => [INavigationManager::TYPE_ACTION],
			'guest' => [INavigationManager::TYPE_GUEST],
		];
	}

	/**
	 * @dataProvider dataUnmodifiedTypes
	 */
	public function testOtherNavigationTypesAreUnmodified(string $type): void {
		$entries = [
			'entry' => ['type' => $type],
		];

		$this->decorated
			->expects(self::once())
			->method('getAll')
			->with($type)
			->willReturn($entries);

		$this->config
			->expects(self::never())
			->method('getSystemValue');

		$this->assertSame(
			$entries,
			$this->navigation->getAll($type),
		);
	}

	public function dataInvalidConfiguration(): array {
		return [
			'false' => [false],
			'null' => [null],
			'string' => ['admin'],
			'empty list' => [[]],
			'invalid values' => [[false, 42, ['admin']]],
		];
	}

	/**
	 * @dataProvider dataInvalidConfiguration
	 */
	public function testInvalidConfigurationIsIgnored(mixed $value): void {
		$entries = [
			'admin' => ['type' => 'settings'],
		];

		$this->decorated
			->method('getAll')
			->willReturn($entries);

		$this->config
			->method('getSystemValue')
			->willReturn($value);

		$this->assertSame(
			$entries,
			$this->navigation->getAll(INavigationManager::TYPE_SETTINGS),
		);
	}

	public function testDelegatesNavigationOperations(): void {
		$entry = [
			'id' => 'files',
			'type' => 'link',
		];

		$user = $this->createMock(IUser::class);

		$this->decorated
			->expects(self::once())
			->method('add')
			->with($entry);

		$this->decorated
			->expects(self::once())
			->method('setActiveEntry')
			->with('files');

		$this->decorated
			->expects(self::once())
			->method('getActiveEntry')
			->willReturn('files');

		$this->decorated
			->expects(self::once())
			->method('setUnreadCounter')
			->with('files', 5);

		$this->decorated
			->expects(self::once())
			->method('get')
			->with('files')
			->willReturn($entry);

		$this->decorated
			->expects(self::once())
			->method('getDefaultEntryIdForUser')
			->with($user, false)
			->willReturn('files');

		$this->decorated
			->expects(self::once())
			->method('getDefaultEntryIds')
			->willReturn(['files']);

		$this->decorated
			->expects(self::once())
			->method('setDefaultEntryIds')
			->with(['files']);

		$this->navigation->add($entry);
		$this->navigation->setActiveEntry('files');
		$this->navigation->setUnreadCounter('files', 5);
		$this->navigation->setDefaultEntryIds(['files']);

		$this->assertSame('files', $this->navigation->getActiveEntry());
		$this->assertSame($entry, $this->navigation->get('files'));
		$this->assertSame(
			'files',
			$this->navigation->getDefaultEntryIdForUser($user, false),
		);
		$this->assertSame(
			['files'],
			$this->navigation->getDefaultEntryIds(),
		);
	}

	public function testClosureRegistrationIsDelegated(): void {
		$callback = static fn (): ?array => null;

		$this->decorated
			->expects(self::once())
			->method('add')
			->with($callback);

		$this->navigation->add($callback);
	}
}
