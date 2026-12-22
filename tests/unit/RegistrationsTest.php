<?php

/*
 * @copyright Copyright (c) 2021 T-Systems International
 *
 * @author Bernd Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * @license GNU AGPL version 3 or any later version
 *
 */

declare(strict_types=1);

use OC\AppFramework\Bootstrap\Coordinator;
use OC\Search\SearchComposer;
use OCA\NMCTheme\AppInfo\Application;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCA\NMCTheme\Search\SearchComposerDecorator;
use OCA\NMCTheme\Service\NMCThemesService;
use OCA\NMCTheme\URLGeneratorDecorator;
use OCA\Theming\Service\ThemesService;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

class RegistrationsTest extends TestCase {
	private Application $app;

	public function setUp() :void {
		parent::setUp();

		$this->app = new Application();
		$coordinator = \OC::$server->get(Coordinator::class);
		$this->app->register($coordinator->getRegistrationContext()->for('nmctheme'));
	}

	public function testThemingOverrideRegistration() :void {
		$themesService = \OC::$server->getRegisteredAppContainer('theming')->get(ThemesService::class);
		$this->assertInstanceOf(NMCThemesService::class, $themesService, 'FATAL: NMCTheme is not registered!');
	}

	public function testDecoratedURLGenerator() :void {
		$urlGenerator = $this->app->getContainer()->get(IURLGenerator::class);
		$this->assertInstanceOf(URLGeneratorDecorator::class, $urlGenerator, 'FATAL: URLGeneratorDecorator failed to register!');
	}

	public function testDecoratedIFactoryL10N() :void {
		$factoryDecorator = $this->app->getContainer()->get(IFactory::class);
		$this->assertInstanceOf(FactoryDecorator::class, $factoryDecorator, 'FATAL: L10N FactoryDecorator failed to register!');
	}

	public function testDecoratedSearchComposer() :void {
		$searchComposer = $this->app->getContainer()->get(SearchComposer::class);
		$this->assertInstanceOf(SearchComposerDecorator::class, $searchComposer, 'FATAL: SearchComposerDecorator (Search\\IProvider blacklister) failed to register!');
	}

	public function testDecoratedNavigationManager(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\NavigationManagerDecorator::class,
			\OCP\Server::get(\OCP\INavigationManager::class),
		);
	}

	public function testDecoratedMimeIconProvider(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\MimeIconProviderDecorator::class,
			\OCP\Server::get(\OCP\Preview\IMimeIconProvider::class),
		);
	}

	public function testDecoratedJSResourceLocator(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\JSResourceLocatorExtension::class,
			\OCP\Server::get(\OC\Template\JSResourceLocator::class),
		);
	}

	public function testMimeIconControllerDependencies(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\Controller\MimeIconController::class,
			$this->app->getContainer()->get(
				\OCA\NMCTheme\Controller\MimeIconController::class,
			),
		);
	}

	public function testTouchIconControllerDependencies(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\Controller\TouchIconController::class,
			$this->app->getContainer()->get(
				\OCA\NMCTheme\Controller\TouchIconController::class,
			),
		);
	}

	public function testL10NAppendControllerDependencies(): void {
		$this->assertInstanceOf(
			\OCA\NMCTheme\Controller\L10NAppendController::class,
			$this->app->getContainer()->get(
				\OCA\NMCTheme\Controller\L10NAppendController::class,
			),
		);
	}

	public function testBeforeTemplateRenderedListenerDependencies(): void {
		$listener = $this->app->getContainer()->get(
			\OCA\NMCTheme\Listener\BeforeTemplateRenderedListener::class,
		);

		$this->assertInstanceOf(
			\OCA\NMCTheme\Listener\BeforeTemplateRenderedListener::class,
			$listener,
		);

		$listener->handle(
			$this->createMock(\OCP\EventDispatcher\Event::class),
		);
	}

	public function testBeforeLoginTemplateRenderedListenerDependencies(): void {
		$listener = $this->app->getContainer()->get(
			\OCA\NMCTheme\Listener\BeforeLoginTemplateRenderedListener::class,
		);

		$this->assertInstanceOf(
			\OCA\NMCTheme\Listener\BeforeLoginTemplateRenderedListener::class,
			$listener,
		);

		$listener->handle(
			$this->createMock(\OCP\EventDispatcher\Event::class),
		);
	}
}
