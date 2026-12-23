<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Service;

use OCP\AppFramework\Http\Template\PublicTemplateResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IUserSession;

final class UserMenuInitialStateService {
	/**
	 * @psalm-api
	 */
	public function __construct(
		private readonly IUserSession $userSession,
		private readonly IInitialState $initialState,
	) {
	}

	public function provideFor(TemplateResponse $response): void {
		if ($response instanceof PublicTemplateResponse
			|| $response->getRenderAs() !== TemplateResponse::RENDER_AS_USER) {
			return;
		}

		$email = trim($this->userSession->getUser()?->getEMailAddress() ?? '');

		if ($email !== '') {
			$this->initialState->provideInitialState('userEmail', $email);
		}
	}
}
