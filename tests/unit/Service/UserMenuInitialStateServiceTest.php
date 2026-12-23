<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Tests\Service;

use OCA\NMCTheme\Service\UserMenuInitialStateService;
use OCP\AppFramework\Http\Template\PublicTemplateResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class UserMenuInitialStateServiceTest extends TestCase {
	private IUserSession&MockObject $userSession;
	private IInitialState&MockObject $initialState;
	private UserMenuInitialStateService $service;

	protected function setUp(): void {
		parent::setUp();

		$this->userSession = $this->createMock(IUserSession::class);
		$this->initialState = $this->createMock(IInitialState::class);

		$this->service = new UserMenuInitialStateService(
			$this->userSession,
			$this->initialState,
		);
	}

	private function createResponse(string $renderAs): TemplateResponse {
		$response = $this->createMock(TemplateResponse::class);
		$response->method('getRenderAs')->willReturn($renderAs);

		return $response;
	}

	public function testProvidesEmailForAuthenticatedUser(): void {
		$user = $this->createMock(IUser::class);

		$user->method('getEMailAddress')
			->willReturn('  user@example.test  ');

		$this->userSession->method('getUser')
			->willReturn($user);

		$this->initialState
			->expects(self::once())
			->method('provideInitialState')
			->with('userEmail', 'user@example.test');

		$this->service->provideFor(
			$this->createResponse(TemplateResponse::RENDER_AS_USER),
		);
	}

	public function testDoesNotProvideEmailForAnonymousUser(): void {
		$this->userSession->method('getUser')
			->willReturn(null);

		$this->initialState
			->expects(self::never())
			->method('provideInitialState');

		$this->service->provideFor(
			$this->createResponse(TemplateResponse::RENDER_AS_USER),
		);
	}

	public function testDoesNotProvideMissingEmail(): void {
		$user = $this->createMock(IUser::class);

		$user->method('getEMailAddress')
			->willReturn(null);

		$this->userSession->method('getUser')
			->willReturn($user);

		$this->initialState
			->expects(self::never())
			->method('provideInitialState');

		$this->service->provideFor(
			$this->createResponse(TemplateResponse::RENDER_AS_USER),
		);
	}

	public function testDoesNotProvideBlankEmail(): void {
		$user = $this->createMock(IUser::class);

		$user->method('getEMailAddress')
			->willReturn('   ');

		$this->userSession->method('getUser')
			->willReturn($user);

		$this->initialState
			->expects(self::never())
			->method('provideInitialState');

		$this->service->provideFor(
			$this->createResponse(TemplateResponse::RENDER_AS_USER),
		);
	}

	public function testDoesNotReadUserForPublicTemplate(): void {
		$this->userSession
			->expects(self::never())
			->method('getUser');

		$this->initialState
			->expects(self::never())
			->method('provideInitialState');

		$this->service->provideFor(
			$this->createResponse(TemplateResponse::RENDER_AS_PUBLIC),
		);
	}

	public function testDoesNotReadUserForPublicTemplateResponse(): void {
		$response = $this->createMock(PublicTemplateResponse::class);

		$response->method('getRenderAs')
			->willReturn(TemplateResponse::RENDER_AS_USER);

		$this->userSession
			->expects(self::never())
			->method('getUser');

		$this->initialState
			->expects(self::never())
			->method('provideInitialState');

		$this->service->provideFor($response);
	}
}
