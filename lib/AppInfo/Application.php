<?php

/**
 * @copyright Copyright (c) 2023 T-Systems International
 *
 * @author B. Rederlechner <bernd.rederlechner@t-systems.com>
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\AppInfo;

use OC\AppFramework\Bootstrap\Coordinator;
use OC\AppFramework\DependencyInjection\DIContainer;
use OC\L10N\Factory;
use OC\NavigationManager;
use OC\Search\SearchComposer;
use OC\ServerContainer;
use OC\Template\JSCombiner;
use OC\Template\JSResourceLocator;
use OC\URLGenerator;
use OCA\NMCTheme\JSResourceLocatorExtension;
use OCA\NMCTheme\L10N\FactoryDecorator;
use OCA\NMCTheme\Listener\BeforeLoginTemplateRenderedListener;
use OCA\NMCTheme\Listener\BeforeTemplateRenderedListener;
use OCA\NMCTheme\MimeIconProviderDecorator;
use OCA\NMCTheme\NavigationManagerDecorator;
use OCA\NMCTheme\Search\SearchComposerDecorator;
use OCA\NMCTheme\Service\MimeTypeAliasResolver;
use OCA\NMCTheme\Service\NMCThemesService;
use OCA\NMCTheme\Themes\Magenta;
use OCA\NMCTheme\Themes\MagentaDark;
use OCA\NMCTheme\Themes\MagentaLight;
use OCA\NMCTheme\Themes\TeleNeoWebFont;
use OCA\NMCTheme\URLGeneratorDecorator;
use OCA\Theming\Service\ThemesService;
use OCA\Theming\Themes\DarkHighContrastTheme;
use OCA\Theming\Themes\DarkTheme;
use OCA\Theming\Themes\DefaultTheme;
use OCA\Theming\Themes\DyslexiaFont;
use OCA\Theming\Themes\HighContrastTheme;
use OCA\Theming\Themes\LightTheme;
use OCA\Theming\Themes\ReducedMotion;
use OCP\App\IAppManager;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\QueryException;
use OCP\Config\IUserConfig;
use OCP\Files\IMimeTypeDetector;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\INavigationManager;
// FIXME: required private accesses; we have to find better ways
// when integrating upstream
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\L10N\IFactory;
use OCP\Preview\IMimeIconProvider;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class Application extends App implements IBootstrap {
	public const string APP_ID = 'nmctheme';

	/**
	 * @psalm-api
	 */
	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	/**
	 * Access the internal server container to register core decorators.
	 *
	 * Nextcloud 35 exposes the app container as a PSR container, which
	 * does not provide the internal getServer() method.
	 */
	private function getServerContainer(): ServerContainer {
		$container = $this->getContainer();

		if (!$container instanceof DIContainer) {
			throw new \LogicException(
				'NMCTheme requires the Nextcloud DI container',
			);
		}

		return $container->getServer();
	}

	/**
	 * Services are aquired by DI with priority for registrations for the own app.
	 * As ThemesService is registered before or after nmctheme, and we want to
	 * register NMCTheme version instead we either have to:
	 * - register a theming app container early if nmctheme is registered before
	 *   theming
	 * - use the already registered container if theming is registered before
	 *   nmctheme
	 *
	 * The "foreign" theming container can the be used for enforcing the registration
	 * of the NMCThemesService factory method.
	 */
	public function otherAppContainer(string $appName): DIContainer {
		try {
			$container = $this->getServerContainer()->getRegisteredAppContainer($appName);
		} catch (QueryException $e) {
			$container = new DIContainer($appName);
			$this->getServerContainer()->registerAppContainer($appName, $container);
		}

		return $container;
	}

	/**
	 * Decorate the IURLGenerator to intercept request for theming favicons.
	 */
	protected function registerURLGeneratorDecorator(): void {
		$this->getServerContainer()->registerService(IURLGenerator::class, function () {
			return new URLGeneratorDecorator(
				$this->getServerContainer()->get(URLGenerator::class),
			);
		});
	}

	/**
	 * Take mimetype customisations out of our nmctheme package, not from anywhere else
	 */
	protected function registerMimeTypeCustomisations(): void {
		$this->getServerContainer()->registerService(IMimeTypeDetector::class, function (ContainerInterface $c) {
			return new \OC\Files\Type\Detection(
				$c->get(IURLGenerator::class),
				$c->get(LoggerInterface::class),
				$c->get(IAppManager::class)->getAppPath(self::APP_ID) . '/resources/config/',
				\OC::$SERVERROOT . '/resources/config/'
			);
		});
	}

	/**
	 * Decorate the IURLGenerator to intercept request for theming favicons.
	 */
	protected function registerJSResourceLocatorExtension(): void {
		$this->getServerContainer()->registerService(JSResourceLocator::class, function (ContainerInterface $c) {
			return new JSResourceLocatorExtension(
				$c->get(LoggerInterface::class),
				$c->get(IConfig::class),
				$this->getServerContainer()->get(JSCombiner::class),
				$c->get(IAppManager::class),
				$c->get(IFactory::class),
				$c->get(IURLGenerator::class),
			);
		});
	}

	/**
	 * Decorate the IMimeIconProvider.
	 */
	protected function registerMimeIconProviderDecorator(): void {
		$this->getServerContainer()->registerService(IMimeIconProvider::class, function (ContainerInterface $c) {
			return new MimeIconProviderDecorator(
				new MimeTypeAliasResolver(
					$c->get(IMimeTypeDetector::class),
				),
				$c->get(IAppManager::class),
				$c->get(IURLGenerator::class),
			);
		});
	}

	/**
	 * Decorate the INavigationManager.
	 */
	protected function registerNavigationManagerDecorator(): void {
		$this->getServerContainer()->registerService(INavigationManager::class, function (ContainerInterface $c) {
			return new NavigationManagerDecorator(
				$c->get(IConfig::class),
				$this->getServerContainer()->get(NavigationManager::class),
			);
		});
	}

	/**
	 * Decorate the L10N IFactory of server with the L10N theming factory
	 * so that any request for translation is either overridden by a value
	 * from this app or delegated to the original factory.
	 *
	 * Provide the app manager and server root to allow the decorator
	 * to resolve translation files independently of private methods
	 * in the Nextcloud L10N factory.
	 */
	protected function registerIFactoryDecorator(IRegistrationContext $context): void {
		$this->getServerContainer()->registerService(IFactory::class, function (ContainerInterface $c) {
			return new FactoryDecorator(
				$c->get(IConfig::class),
				$this->getServerContainer()->get(Factory::class),
				$c->get(IAppManager::class),
				\OC::$SERVERROOT,
				$c->get(LoggerInterface::class),
			);
		});

		$context->registerServiceAlias(Factory::class, IFactory::class);
		$context->registerServiceAlias(FactoryDecorator::class, IFactory::class);
	}

	/**
	 * Decorate SearchComposer with blacklisted, unwanted search providers -
	 * to avoid them from being listed and used for searches
	 *
	 * For blacklisting, the ids of the Search\IProvider is used
	 */
	protected function registerSearchComposerDecorator(): void {
		$this->getServerContainer()->registerService(\OC\Search\SearchComposer::class,
			function (ContainerInterface $c) {
				return new SearchComposerDecorator(
					new SearchComposer(
						$c->get(Coordinator::class),
						$c->get(ContainerInterface::class),
						$c->get(IURLGenerator::class),
						$c->get(LoggerInterface::class),
						$c->get(IAppConfig::class),
						$c->get(IAppManager::class),
					),
					[
						'contacts', // from apps/dav
						'calendar',
						'tasks',
						'settings_apps', // from apps/settings
						'settings',
						'users',
						'systemtags', // from apps/systemtags (first candidate to enable in the future!)
						'comments'    // from apps comments, (to enable as soon as comments is supported)
					]
				);
			});
	}

	/**
	 * Register all kind of decorators so that the theme is in control
	 * of:
	 * - the set of available themes
	 * - the translations (to be overridden)
	 * - the favicons
	 */
	#[\Override]
	public function register(IRegistrationContext $context): void {

		/**
		 * Register decorators softly extending Nextcloud upstream standard
		 */

		// explicitly register own NMCThemesManager to override the Nextcloud standard
		$this->otherAppContainer('theming')->registerService(ThemesService::class, function (ContainerInterface $c) {
			return new NMCThemesService(
				$c->get(IUserSession::class),
				$c->get(IConfig::class),
				$c->get(IUserConfig::class),
				$c->get(LoggerInterface::class),
				$c->get(Magenta::class),
				[$c->get(MagentaLight::class), $c->get(MagentaDark::class)],
				[$c->get(TeleNeoWebFont::class)],
				$c->get(DefaultTheme::class),   // the rest is overhead due to undefined interface (yet)
				$c->get(LightTheme::class),
				$c->get(DarkTheme::class),
				$c->get(HighContrastTheme::class),
				$c->get(DarkHighContrastTheme::class),
				$c->get(DyslexiaFont::class),
				$c->get(ReducedMotion::class)
			);
		});

		// intercept language reference generation to deviate to appender service
		$this->registerJSResourceLocatorExtension();

		// intercept requests for favicons to enforce own behavior
		$this->registerURLGeneratorDecorator();

		// intercept requests for main navigation elements
		$this->registerMimeIconProviderDecorator();

		// intercept requests for main navigation elements
		$this->registerNavigationManagerDecorator();

		// intercept requests for translations, theme specific translations have prio
		$this->registerIFactoryDecorator($context);

		// load mimetype customisations from within the theme to keep all customisations in one place
		$this->registerMimeTypeCustomisations();

		// blacklist unwanted search providers for full-text search
		$this->registerSearchComposerDecorator();

		/**
		 * Add listeners that can inject additional information or scripts before rendering
		 */

		// the listener is helpful to enforce theme constraints and inject additional parts
		$context->registerEventListener(BeforeLoginTemplateRenderedEvent::class, BeforeLoginTemplateRenderedListener::class);
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, BeforeTemplateRenderedListener::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
		// Load a minimal NMC fallback stylesheet for exception error pages.
		// printExceptionErrorPage() bypasses the regular template rendering events
		// and therefore does not receive the normal NMC theme assets.
		\OCP\Util::addStyle('nmctheme', 'error');
	}
}
