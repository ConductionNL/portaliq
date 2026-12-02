<?php

/**
 * Tests for RetiredBundleController: the WOO bundle is gone, and its addresses
 * redirect to the authored site.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\RetiredBundleController;
use OCA\Portaliq\Service\RetiredBundleAddress;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IAppConfig;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The retired surface stays retired, and every old address still lands.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-vendored-bundle-must-leave-the-repository
 */
#[CoversClass(RetiredBundleController::class)]
#[UsesClass(RetiredBundleAddress::class)]
#[UsesClass(\OCA\Portaliq\Middleware\Support\ApiPathAliases::class)]
#[UsesClass(\OCA\Portaliq\Middleware\Support\StandardProtocolPaths::class)]
final class RetiredBundleControllerTest extends TestCase {

	/**
	 * The app root.
	 */
	private const APP_ROOT = __DIR__ . '/../../..';

	/**
	 * The request.
	 *
	 * @var IRequest&MockObject
	 */
	private IRequest&MockObject $request;

	/**
	 * The app config.
	 *
	 * @var IAppConfig&MockObject
	 */
	private IAppConfig&MockObject $appConfig;

	/**
	 * The controller under test.
	 *
	 * @var RetiredBundleController
	 */
	private RetiredBundleController $controller;

	/**
	 * Build the controller with mocked collaborators.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->request = $this->createMock(IRequest::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
		$urlGenerator = $this->createMock(IURLGenerator::class);
		$urlGenerator->method('linkToRoute')->willReturnCallback(
			static fn (string $name, array $params = []): string => match ($name) {
				'portaliq.portalPage.site' => '/index.php/apps/portaliq/site',
				'portaliq.portalPage.sitePath' => '/index.php/apps/portaliq/site/' . $params['path'],
				default => '/unexpected/' . $name,
			}
		);

		$this->controller = new RetiredBundleController('portaliq', $this->request, $this->appConfig, $urlGenerator);
	}//end setUp()

	/**
	 * Name the portal the old paths go to.
	 *
	 * @param string $portal The portal slug, '' for none.
	 *
	 * @return void
	 */
	private function movedTo(string $portal): void {
		$this->appConfig->method('getValueString')
			->with('portaliq', 'bundled_site_portal_woo', '')
			->willReturn($portal);
	}//end movedTo()

	/**
	 * The bundle's build output is gone from the app.
	 *
	 * @return void
	 */
	public function testTheBundleIsGone(): void {
		$this->assertDirectoryDoesNotExist(self::APP_ROOT . '/build/woo');
		$this->assertDirectoryDoesNotExist(self::APP_ROOT . '/woo');
	}//end testTheBundleIsGone()

	/**
	 * The controller that served the bundle is gone, and no route names it.
	 *
	 * @return void
	 */
	public function testTheBundleHostAndItsRoutesAreGone(): void {
		$this->assertFileDoesNotExist(self::APP_ROOT . '/lib/Controller/BundledSiteController.php');
		$this->assertFalse(class_exists('OCA\Portaliq\Controller\BundledSiteController'));

		$routes = (require self::APP_ROOT . '/appinfo/routes.php')['routes'];
		$names = array_column($routes, 'name');
		$this->assertNotContains('bundledSite#serve', $names);
		$this->assertNotContains('bundledSite#servePath', $names);

		$woo = array_values(array_filter(
			$routes,
			static fn (array $route): bool => $route['url'] === '/woo' || str_starts_with($route['url'], '/woo/')
		));
		$this->assertCount(2, $woo, '/woo and /woo/{path} must still answer, or old links 404');
		foreach ($woo as $route) {
			$this->assertSame('retiredBundle#redirect', $route['name']);
		}
	}//end testTheBundleHostAndItsRoutesAreGone()

	/**
	 * Every route the bundle answered redirects with 302 to the authored site,
	 * never to a bundle file.
	 *
	 * @return array<string, array{string}>
	 */
	public static function bundlePaths(): array {
		$root = self::APP_ROOT . '/openspec/changes';
		$files = array_merge(
			glob($root . '/retire-the-vendored-woo-bundle/bundle-routes.json') ?: [],
			glob($root . '/archive/*-retire-the-vendored-woo-bundle/bundle-routes.json') ?: []
		);
		$record = json_decode((string)file_get_contents($files[0]), true, 512, JSON_THROW_ON_ERROR);

		$cases = [];
		foreach ($record['routes'] as $route) {
			$path = str_replace([':id', ':type'], ['0f3c9a52', 'applicaties'], $route['path']);
			$cases[$route['path']] = [ltrim($path === '*' ? '/onbekend' : $path, '/')];
		}

		return $cases;
	}//end bundlePaths()

	/**
	 * Each old path redirects to the site of the default portal.
	 *
	 * @param string $path The path under `/woo`.
	 *
	 * @return void
	 */
	#[DataProvider('bundlePaths')]
	public function testEveryOldPathRedirectsToTheSite(string $path): void {
		$this->movedTo(portal: '');
		$this->request->method('getRequestUri')->willReturn('/index.php/apps/portaliq/woo/' . $path);

		$response = $this->controller->redirect(path: $path);

		$this->assertInstanceOf(RedirectResponse::class, $response);
		$this->assertSame(302, $response->getStatus());
		$this->assertStringStartsWith('/index.php/apps/portaliq/site', $response->getRedirectURL());
		$this->assertStringEndsWith('portal=open-publicaties', $response->getRedirectURL());
	}//end testEveryOldPathRedirectsToTheSite()

	/**
	 * The home lands on the site's home of the configured portal.
	 *
	 * @return void
	 */
	public function testTheHomeRedirectsToTheConfiguredPortal(): void {
		$this->movedTo(portal: ' gemeente-x ');
		$this->request->method('getRequestUri')->willReturn('/index.php/apps/portaliq/woo');

		$response = $this->controller->redirect();

		$this->assertSame('/index.php/apps/portaliq/site?portal=gemeente-x', $response->getRedirectURL());
	}//end testTheHomeRedirectsToTheConfiguredPortal()

	/**
	 * A publication keeps its id and the search keeps its query.
	 *
	 * @return void
	 */
	public function testAPublicationKeepsItsIdAndTheQueryIsKept(): void {
		$this->movedTo(portal: 'open-publicaties');
		$this->request->method('getRequestUri')->willReturn('/index.php/apps/portaliq/woo/publicatie/abc-123?q=begroting&page=2');

		$response = $this->controller->redirect(path: 'publicatie/abc-123');

		$this->assertSame(
			'/index.php/apps/portaliq/site/publicatie/abc-123?q=begroting&page=2&portal=open-publicaties',
			$response->getRedirectURL()
		);
	}//end testAPublicationKeepsItsIdAndTheQueryIsKept()

	/**
	 * A portal the request already names is not overridden.
	 *
	 * @return void
	 */
	public function testAPortalInTheQueryIsKept(): void {
		$this->movedTo(portal: 'open-publicaties');
		$this->request->method('getRequestUri')->willReturn('/index.php/apps/portaliq/woo/zoeken?portal=andere');

		$response = $this->controller->redirect(path: 'zoeken');

		$this->assertSame('/index.php/apps/portaliq/site/zoeken?portal=andere', $response->getRedirectURL());
	}//end testAPortalInTheQueryIsKept()

	/**
	 * Sign-in goes to the own area, an administration screen to the home, and
	 * a path that climbs out stays on the site.
	 *
	 * @return void
	 */
	public function testSignInAdministrationAndClimbingLandOnTheSite(): void {
		$this->movedTo(portal: 'open-publicaties');
		$this->request->method('getRequestUri')->willReturn('/index.php/apps/portaliq/woo/x');

		$this->assertSame(
			'/index.php/apps/portaliq/site/mijn?portal=open-publicaties',
			$this->controller->redirect(path: 'login')->getRedirectURL()
		);
		$this->assertSame(
			'/index.php/apps/portaliq/site?portal=open-publicaties',
			$this->controller->redirect(path: 'beheer/applicaties')->getRedirectURL()
		);
		$this->assertSame(
			'/index.php/apps/portaliq/site/lib?portal=open-publicaties',
			$this->controller->redirect(path: '../../lib')->getRedirectURL()
		);
	}//end testSignInAdministrationAndClimbingLandOnTheSite()
}//end class
