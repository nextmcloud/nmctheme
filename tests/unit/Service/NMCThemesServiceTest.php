<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Service;

use OCA\Theming\ITheme;

class NMCThemesServiceTest extends NMCThemesServiceTestCase {
	private const STATIC_THEMES = [
		'teleneoweb',
		'static1',
		'static2',
	];

	private function configureUser(string $storedThemes): void {
		$this->config
			->method('getSystemValueString')
			->willReturn('');

		$this->userConfig
			->method('getValueString')
			->with('test-user', 'nmctheme', 'enabled-themes', '[]')
			->willReturn($storedThemes);

		$this->userSession
			->method('getUser')
			->willReturn($this->user);

		$this->user
			->method('getUID')
			->willReturn('test-user');
	}

	private function expectStoredThemes(array $themes): void {
		$this->userConfig
			->expects(self::once())
			->method('setValueString')
			->with(
				'test-user',
				'nmctheme',
				'enabled-themes',
				json_encode($themes, JSON_THROW_ON_ERROR),
			);
	}

	public function testClassMapping(): void {
		$this->assertSame(
			[
				'default' => $this->defaultTheme,
				'dark-magenta' => $this->selectableThemes[0],
				'selectable1' => $this->selectableThemes[1],
				'selectable2' => $this->selectableThemes[2],
				'teleneoweb' => $this->staticThemes[0],
				'static1' => $this->staticThemes[1],
				'static2' => $this->staticThemes[2],
			],
			$this->themesService->getThemes(),
		);
	}

	public function testAnonymousDefault(): void {
		$this->config->method('getSystemValueString')->willReturn('');
		$this->userSession->method('getUser')->willReturn(null);

		$this->userConfig->expects(self::never())->method('getValueString');

		$this->assertSame(
			['default', ...self::STATIC_THEMES],
			$this->themesService->getEnabledThemes(),
		);
	}

	public function dataEnforcedTheme(): array {
		return [
			['default'],
			['dark-magenta'],
			['selectable2'],
		];
	}

	/**
	 * @dataProvider dataEnforcedTheme
	 */
	public function testEnforcedTheme(string $themeId): void {
		$this->config
			->method('getSystemValueString')
			->willReturn($themeId);

		$this->userSession->expects(self::never())->method('getUser');
		$this->userConfig->expects(self::never())->method('getValueString');

		$this->assertSame(
			[$themeId, ...self::STATIC_THEMES],
			$this->themesService->getEnabledThemes(),
		);
	}

	public function dataInvalidEnforcedTheme(): array {
		return [
			['unknown-theme'],
			['selectable1'],
			['teleneoweb'],
		];
	}

	/**
	 * @dataProvider dataInvalidEnforcedTheme
	 */
	public function testInvalidEnforcedTheme(string $themeId): void {
		$this->config
			->method('getSystemValueString')
			->willReturn($themeId);

		$this->userSession
			->method('getUser')
			->willReturn(null);

		$this->assertSame(
			['default', ...self::STATIC_THEMES],
			$this->themesService->getEnabledThemes(),
		);
	}

	public function dataUserThemes(): array {
		return [
			'no selection' => ['[]', ['default']],
			'obsolete themes' => ['["blackbeard","sparrow"]', ['default']],
			'font only' => ['["selectable1","unknown"]', ['default', 'selectable1']],
			'valid theme and font' => [
				'["selectable2","selectable1","unknown","static1"]',
				['selectable2', 'selectable1'],
			],
			'multiple themes' => [
				'["dark-magenta","default","selectable2"]',
				['dark-magenta'],
			],
			'duplicate entries' => [
				'["dark-magenta","dark-magenta","teleneoweb"]',
				['dark-magenta'],
			],
			'invalid JSON' => ['{', ['default']],
			'null' => ['null', ['default']],
			'JSON object' => ['{"theme":"dark-magenta"}', ['default']],
			'JSON string' => ['"dark-magenta"', ['default']],
			'invalid entries' => ['[null,1,{},[]]', ['default']],
		];
	}

	/**
	 * @dataProvider dataUserThemes
	 */
	public function testUserThemeSelection(string $stored, array $expected): void {
		$this->configureUser($stored);

		$this->userConfig->expects(self::never())->method('setValueString');

		$this->assertSame(
			[...$expected, ...self::STATIC_THEMES],
			$this->themesService->getEnabledThemes(),
		);
	}

	public function testEnableThemeReplacesCurrentTheme(): void {
		$this->configureUser('["dark-magenta","selectable1"]');

		$expected = ['selectable2', 'selectable1', ...self::STATIC_THEMES];

		$this->expectStoredThemes($expected);

		$this->assertSame(
			$expected,
			$this->themesService->enableTheme($this->selectableThemes[2]),
		);
	}

	public function testEnableFontRetainsCurrentTheme(): void {
		$this->configureUser('["dark-magenta"]');

		$expected = ['dark-magenta', 'selectable1', ...self::STATIC_THEMES];

		$this->expectStoredThemes($expected);

		$this->assertSame(
			$expected,
			$this->themesService->enableTheme($this->selectableThemes[1]),
		);
	}

	public function testDisableActiveThemeFallsBackToDefault(): void {
		$this->configureUser('["dark-magenta","selectable1"]');

		$expected = ['default', 'selectable1', ...self::STATIC_THEMES];

		$this->expectStoredThemes($expected);

		$this->assertSame(
			$expected,
			$this->themesService->disableTheme($this->selectableThemes[0]),
		);
	}

	public function testDisableFontKeepsOtherThemes(): void {
		$this->configureUser('["dark-magenta","selectable1"]');

		$expected = ['dark-magenta', ...self::STATIC_THEMES];

		$this->expectStoredThemes($expected);

		$this->assertSame(
			$expected,
			$this->themesService->disableTheme($this->selectableThemes[1]),
		);
	}

	public function testStaticThemeCannotBeDisabled(): void {
		$this->configureUser('["dark-magenta"]');

		$this->userConfig->expects(self::never())->method('setValueString');

		$this->assertSame(
			['dark-magenta', ...self::STATIC_THEMES],
			$this->themesService->disableTheme($this->staticThemes[0]),
		);
	}

	public function testDefaultThemeCannotBeDisabled(): void {
		$this->configureUser('["default"]');

		$this->userConfig->expects(self::never())->method('setValueString');

		$this->assertSame(
			['default', ...self::STATIC_THEMES],
			$this->themesService->disableTheme($this->defaultTheme),
		);
	}

	public function testUnknownThemeCannotBeEnabled(): void {
		$this->configureUser('["dark-magenta"]');

		$theme = $this->createMock(ITheme::class);
		$theme->method('getId')->willReturn('unknown-theme');

		$this->userConfig->expects(self::never())->method('setValueString');

		$this->assertSame(
			['dark-magenta', ...self::STATIC_THEMES],
			$this->themesService->enableTheme($theme),
		);
	}

	public function testEnforcedThemeCannotBeChanged(): void {
		$this->config
			->method('getSystemValueString')
			->willReturn('dark-magenta');

		$this->userConfig->expects(self::never())->method('setValueString');
		$this->userSession->expects(self::never())->method('getUser');

		$expected = ['dark-magenta', ...self::STATIC_THEMES];

		$this->assertSame(
			$expected,
			$this->themesService->enableTheme($this->defaultTheme),
		);

		$this->assertSame(
			$expected,
			$this->themesService->disableTheme($this->selectableThemes[0]),
		);
	}
}
