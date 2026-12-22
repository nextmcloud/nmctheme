<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme;

use OCP\IConfig;
use OCP\INavigationManager;
use OCP\IUser;

class NavigationManagerDecorator implements INavigationManager {
	public function __construct(
		private readonly IConfig $config,
		private readonly INavigationManager $decorated,
	) {
	}

	#[\Override]
	public function add(array|callable $entry): void {
		$this->decorated->add($entry);
	}

	#[\Override]
	public function setActiveEntry(string $appId): void {
		$this->decorated->setActiveEntry($appId);
	}

	#[\Override]
	public function getActiveEntry(): ?string {
		return $this->decorated->getActiveEntry();
	}

	#[\Override]
	public function getAll(string $type = self::TYPE_APPS): array {
		$entries = $this->decorated->getAll($type);

		if ($type !== self::TYPE_SETTINGS && $type !== self::TYPE_ALL) {
			return $entries;
		}

		$disabledEntries = $this->config->getSystemValue(
			'nmc_deactivate_user_menu_entry',
			[],
		);

		if (!is_array($disabledEntries)) {
			return $entries;
		}

		foreach ($disabledEntries as $id) {
			if (!is_string($id)) {
				continue;
			}

			if (
				$type === self::TYPE_SETTINGS
				|| ($entries[$id]['type'] ?? null) === self::TYPE_SETTINGS
			) {
				unset($entries[$id]);
			}
		}

		return $entries;
	}

	#[\Override]
	public function setUnreadCounter(string $id, int $unreadCounter): void {
		$this->decorated->setUnreadCounter($id, $unreadCounter);
	}

	#[\Override]
	public function get(string $id): ?array {
		return $this->decorated->get($id);
	}

	#[\Override]
	public function getDefaultEntryIdForUser(
		?IUser $user = null,
		bool $withFallbacks = true,
	): string {
		return $this->decorated->getDefaultEntryIdForUser(
			$user,
			$withFallbacks,
		);
	}

	#[\Override]
	public function getDefaultEntryIds(): array {
		return $this->decorated->getDefaultEntryIds();
	}

	#[\Override]
	public function setDefaultEntryIds(array $ids): void {
		$this->decorated->setDefaultEntryIds($ids);
	}
}
