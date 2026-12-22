<?php

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Service;

use OCA\NMCTheme\AppInfo\Application;
use OCA\Theming\ITheme;
use OCA\Theming\Service\ThemesService;
use OCA\Theming\Themes\DarkHighContrastTheme;
use OCA\Theming\Themes\DarkTheme;
use OCA\Theming\Themes\DefaultTheme;
use OCA\Theming\Themes\DyslexiaFont;
use OCA\Theming\Themes\HighContrastTheme;
use OCA\Theming\Themes\LightTheme;
use OCA\Theming\Themes\ReducedMotion;
use OCP\Config\IUserConfig;
use OCP\IConfig;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * An alternative ThemesService with the following properties:
 * - you can define the list of themes on boot in service registration
 * - you can set default theme to use
 * - you can define a set of "static" themes to always to include
 * - if no user theme is set, the default (either configured or from registration) is used
 */
class NMCThemesService extends ThemesService {
	private IUserSession $userSession;
	private IConfig $config;

	/** @var ITheme[] */
	private array $themeClasses;

	/** @var string[] */
	private array $staticThemeIds;

	/** @var string[] */
	private array $selectableThemeIds;

	/** @var string[] */
	private array $selectableFontIds;

	/**
	 * Register the different types of themes on service creation
	 *
	 * @param ITheme $default The registered default theme that is
	 *                        used as fallback. It is also selectable.
	 * @param ITheme[] $selectableThemes a list of themes to select one from
	 *                                   as the user theme
	 * @param ITheme[] $staticThemes a list of themes to always include
	 */
	public function __construct(
		IUserSession $userSession,
		IConfig $config,
		private readonly IUserConfig $userConfig,
		LoggerInterface $logger,
		ITheme $default,
		array $selectableThemes,
		array $staticThemes,
		DefaultTheme $defaultTheme,
		LightTheme $lightTheme,
		DarkTheme $darkTheme,
		HighContrastTheme $highContrastTheme,
		DarkHighContrastTheme $darkHighContrastTheme,
		DyslexiaFont $dyslexiaFont,
		ReducedMotion $reducedMotion,
	) {
		parent::__construct(
			$userSession,
			$config,
			$logger,
			$defaultTheme,
			$lightTheme,
			$darkTheme,
			$highContrastTheme,
			$darkHighContrastTheme,
			$dyslexiaFont,
			$reducedMotion,
		);

		$this->userSession = $userSession;
		$this->config = $config;

		$mapThemeIds = static fn (ITheme $theme): string => $theme->getId();

		// Register themes
		$this->staticThemeIds = array_map($mapThemeIds, $staticThemes);
		// Register the system design using the default identifier.

		$nonStaticThemes = array_merge([$default], $selectableThemes);
		$nonStaticThemeIds = array_merge(['default'], array_map($mapThemeIds, $selectableThemes));

		$this->themeClasses = array_merge(array_combine($nonStaticThemeIds, $nonStaticThemes),
			array_combine($this->staticThemeIds, $staticThemes));

		$this->selectableThemeIds = array_map($mapThemeIds,
			array_filter($nonStaticThemes, function (ITheme $theme) {
				return $theme->getType() == ITheme::TYPE_THEME;
			}));

		$this->selectableThemeIds[0] = 'default'; // The system design is always selectable.
		$this->selectableFontIds = array_map($mapThemeIds,
			array_filter($nonStaticThemes, function (ITheme $theme) {
				return $theme->getType() == ITheme::TYPE_FONT;
			}));
	}

	/**
	 * Get the list of all registered themes
	 *
	 * @return ITheme[] the (id, $theme) map of registered themes
	 */
	#[\Override]
	public function getThemes(): array {
		return $this->themeClasses;
	}

	/**
	 * @return list<string>
	 */
	#[\Override]
	public function getEnabledThemes(): array {
		$enforcedThemeId = $this->getEnforcedThemeId();

		if ($enforcedThemeId !== null) {
			return $this->withStaticThemes([$enforcedThemeId]);
		}

		return $this->getUserThemes($this->userSession->getUser());
	}

	/**
	 * @return list<string>
	 */
	#[\Override]
	public function enableTheme(ITheme $theme): array {
		$enforcedThemeId = $this->getEnforcedThemeId();

		if ($enforcedThemeId !== null) {
			return $this->withStaticThemes([$enforcedThemeId]);
		}

		$user = $this->userSession->getUser();
		$enabledThemes = $this->getUserThemes($user);
		$themeId = $theme->getId();

		if ($user === null || in_array($themeId, $enabledThemes, true)) {
			return $enabledThemes;
		}

		if (in_array($themeId, $this->selectableThemeIds, true)) {
			$enabledThemes = array_merge(
				[$themeId],
				array_diff($enabledThemes, $this->selectableThemeIds),
			);
		} elseif (in_array($themeId, $this->selectableFontIds, true)) {
			$enabledThemes[] = $themeId;
		} else {
			return $enabledThemes;
		}

		$enabledThemes = $this->normalizeThemeIds($enabledThemes);

		$this->persistEnabledThemes($user, $enabledThemes);

		return $enabledThemes;
	}

	/**
	 * @return list<string>
	 */
	#[\Override]
	public function disableTheme(ITheme $theme): array {
		$enforcedThemeId = $this->getEnforcedThemeId();

		if ($enforcedThemeId !== null) {
			return $this->withStaticThemes([$enforcedThemeId]);
		}

		$user = $this->userSession->getUser();
		$enabledThemes = $this->getUserThemes($user);
		$themeId = $theme->getId();

		if ($user === null) {
			return $enabledThemes;
		}

		if (
			!in_array($themeId, $enabledThemes, true)
			|| in_array($themeId, $this->staticThemeIds, true)
		) {
			return $enabledThemes;
		}

		$updatedThemes = $this->normalizeThemeIds(
			array_values(array_diff($enabledThemes, [$themeId])),
		);

		if ($updatedThemes !== $enabledThemes) {
			$this->persistEnabledThemes($user, $updatedThemes);
		}

		return $updatedThemes;
	}

	#[\Override]
	public function isEnabled(ITheme $theme): bool {
		return in_array($theme->getId(), $this->getEnabledThemes(), true);
	}

	private function getEnforcedThemeId(): ?string {
		$themeId = $this->config->getSystemValueString('enforce_theme', '');

		return in_array($themeId, $this->selectableThemeIds, true)
			? $themeId
			: null;
	}

	/**
	 * @return list<string>
	 */
	private function getUserThemes(?IUser $user): array {
		if ($user === null) {
			return $this->withStaticThemes(['default']);
		}

		$value = $this->userConfig->getValueString(
			$user->getUID(),
			Application::APP_ID,
			'enabled-themes',
			'[]',
		);

		$themeIds = json_decode($value);

		return $this->normalizeThemeIds(
			is_array($themeIds) ? $themeIds : [],
		);
	}

	/**
	 * @param array<mixed> $themeIds
	 * @return list<string>
	 */
	private function normalizeThemeIds(array $themeIds): array {
		$selectedThemeId = 'default';

		foreach ($themeIds as $themeId) {
			if (is_string($themeId) && in_array($themeId, $this->selectableThemeIds, true)) {
				$selectedThemeId = $themeId;
				break;
			}
		}

		$selectedFonts = array_filter(
			$this->selectableFontIds,
			static fn (string $fontId) => in_array($fontId, $themeIds, true),
		);

		return $this->withStaticThemes(
			array_merge([$selectedThemeId], $selectedFonts),
		);
	}

	/**
	 * @param string[] $themeIds
	 * @return list<string>
	 */
	private function withStaticThemes(array $themeIds): array {
		return array_values(
			array_unique(array_merge($themeIds, $this->staticThemeIds)),
		);
	}

	/**
	 * @param string[] $themeIds
	 */
	private function persistEnabledThemes(IUser $user, array $themeIds): void {
		$this->userConfig->setValueString(
			$user->getUID(),
			Application::APP_ID,
			'enabled-themes',
			json_encode(array_values($themeIds), JSON_THROW_ON_ERROR),
		);
	}
}
