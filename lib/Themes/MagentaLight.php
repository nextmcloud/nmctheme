<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Themes;

class MagentaLight extends Magenta {
	#[\Override]
	public function getId(): string {
		return 'light-magenta';
	}

	#[\Override]
	public function getTitle(): string {
		return $this->l->t('Light Design');
	}

	#[\Override]
	public function getEnableLabel(): string {
		return $this->l->t('Enable light design');
	}

	#[\Override]
	public function getDescription(): string {
		return $this->l->t('A bright black on white design.');
	}

	#[\Override]
	public function getMediaQuery(): string {
		return '(prefers-color-scheme: light)';
	}
}
