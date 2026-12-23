<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Test blacklisting of search providers to avoid unwanted test results
 */

namespace OCA\NMCTheme\Test\Search;

use OC\Search\FilterCollection;
use OC\Search\SearchComposer;
use OCA\NMCTheme\Search\SearchComposerDecorator;
use OCP\IUser;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SearchComposerDecoratorTest extends TestCase {
	private SearchComposer&MockObject $decorated;
	private SearchComposerDecorator $composerService;
	private IUser $user;
	private ISearchQuery $query;

	protected function setUp(): void {
		parent::setUp();

		$this->decorated = $this->createMock(SearchComposer::class);
		$this->user = $this->createMock(IUser::class);
		$this->query = $this->createMock(ISearchQuery::class);

		$this->composerService = new SearchComposerDecorator(
			$this->decorated,
			[
				'contacts',
				'calendar',
				'tasks',
				'settings_apps',
				'settings',
				'users',
				'systemtags',
				'comments',
			],
		);
	}

	public function testGetProviders(): void {
		$route = 'files.view.index';
		$parameters = ['dir' => '/'];

		$this->decorated->expects(self::once())
			->method('getProviders')
			->with($this->user, $route, $parameters)
			->willReturn([
				['id' => 'contacts'],
				['id' => 'files'],
				['id' => 'calendar'],
				['id' => 'tasks'],
				['id' => 'settings_apps'],
				['id' => 'settings'],
				['id' => 'photos'],
				['id' => 'users'],
				['id' => 'systemtags'],
				['id' => 'comments'],
			]);

		$this->assertSame(
			[
				['id' => 'files'],
				['id' => 'photos'],
			],
			$this->composerService->getProviders(
				$this->user,
				$route,
				$parameters,
			),
		);
	}

	public function testSearchBlacklisted(): void {
		$this->decorated->expects(self::never())
			->method('search');

		$result = $this->composerService
			->search($this->user, 'tasks', $this->query)
			->jsonSerialize();

		$this->assertSame('tasks', $result['name']);
		$this->assertFalse($result['isPaginated']);
		$this->assertSame([], $result['entries']);
	}

	public function testSearch(): void {
		$expected = SearchResult::complete('files', []);

		$this->decorated->expects(self::once())
			->method('search')
			->with($this->user, 'files', $this->query)
			->willReturn($expected);

		$this->assertSame(
			$expected,
			$this->composerService->search(
				$this->user,
				'files',
				$this->query,
			),
		);
	}

	public function testBuildFilterList(): void {
		$parameters = ['term' => 'example'];
		$expected = new FilterCollection();

		$this->decorated->expects(self::once())
			->method('buildFilterList')
			->with('files', $parameters)
			->willReturn($expected);

		$this->assertSame(
			$expected,
			$this->composerService->buildFilterList(
				'files',
				$parameters,
			),
		);
	}
}
