<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalHomePageController;
use OCA\Portaliq\Service\Cms\PortalHomePage;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * portaliq-cms: the home-page report is reachable, is reachable by the
 * portal's administrators only, and answers what the classification found.
 *
 * The posture matters more here than on most admin reads: the answer says
 * whether a DRAFT page sits at a route, which is the existence oracle the
 * public content API withholds on purpose.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-without-a-published-home-page-must-be-reported-as-a-configuration-error
 */
class PortalHomePageControllerTest extends TestCase {

	/**
	 * The route table names this controller's method, so the widget's address
	 * reaches a controller rather than Nextcloud's 404 page.
	 */
	public function testTheRouteNamesTheOwnersMethod(): void {
		$routes = require __DIR__ . '/../../../appinfo/routes.php';
		$named = [];
		foreach ((array)($routes['routes'] ?? []) as $route) {
			$named[(string)$route['name']] = (string)$route['verb'] . ' ' . (string)$route['url'];
		}

		$this->assertSame('GET /api/portals/{slug}/home-page', ($named['portalHomePage#index'] ?? ''));
		$this->assertTrue(method_exists(PortalHomePageController::class, 'index'));
	}//end testTheRouteNamesTheOwnersMethod()

	/**
	 * The method opts out of Nextcloud's admin default for signed-in users
	 * only: never for an anonymous visitor, and with CSRF protection kept.
	 *
	 * @return void
	 */
	public function testOnlySignedInUsersReachTheMethod(): void {
		$method = (new ReflectionClass(PortalHomePageController::class))->getMethod('index');

		$this->assertNotEmpty(actual: $method->getAttributes(NoAdminRequired::class));
		$this->assertEmpty($method->getAttributes(PublicPage::class));
		$this->assertEmpty($method->getAttributes(NoCSRFRequired::class));
	}//end testOnlySignedInUsersReachTheMethod()

	/**
	 * A user who does not administer the portal gets not-found, and the
	 * classification is never asked, so the draft oracle stays closed.
	 *
	 * @return void
	 */
	public function testSomeoneWhoDoesNotAdministerThePortalIsRefused(): void {
		$homePage = $this->getMockBuilder(className: PortalHomePage::class)
			->disableOriginalConstructor()
			->onlyMethods(['verdict'])
			->getMock();
		$homePage->expects($this->never())->method('verdict');

		$controller = new PortalHomePageController(
			request: $this->createMock(originalClassName: IRequest::class),
			homePage: $homePage,
			scope: $this->scope(administers: false),
		);
		$response = $controller->index(slug: 'wilgenboom');

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertArrayNotHasKey(key: 'homePage', array: $response->getData());
	}//end testSomeoneWhoDoesNotAdministerThePortalIsRefused()

	public function testTheReportAnswersTheClassification(): void {
		$verdict = ['state' => 'draft', 'route' => '/', 'pageId' => 'page-draft', 'pageTitle' => 'Welkom'];

		$response = $this->controller($verdict)->index(slug: 'wilgenboom');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($verdict, $response->getData()['homePage']);
	}//end testTheReportAnswersTheClassification()

	/**
	 * The slug the administrator's page is showing is the slug asked about.
	 */
	public function testThePortalAskedAboutIsTheOneInTheAddress(): void {
		$homePage = $this->getMockBuilder(PortalHomePage::class)
			->disableOriginalConstructor()
			->onlyMethods(['verdict'])
			->getMock();
		$homePage->expects($this->once())
			->method('verdict')
			->with('wilgenboom')
			->willReturn(['state' => 'missing', 'route' => '/', 'pageId' => null, 'pageTitle' => null]);

		$controller = new PortalHomePageController(
			request: $this->createMock(originalClassName: IRequest::class),
			homePage: $homePage,
			scope: $this->scope(administers: true),
		);

		$this->assertSame('missing', $controller->index(slug: 'wilgenboom')->getData()['homePage']['state']);
	}//end testThePortalAskedAboutIsTheOneInTheAddress()

	/**
	 * A controller over a fixed classification.
	 *
	 * @param array<string, mixed> $verdict The classification to answer.
	 *
	 * @return PortalHomePageController
	 */
	private function controller(array $verdict): PortalHomePageController {
		$homePage = $this->getMockBuilder(PortalHomePage::class)
			->disableOriginalConstructor()
			->onlyMethods(['verdict'])
			->getMock();
		$homePage->method('verdict')->willReturn($verdict);

		return new PortalHomePageController(
			request: $this->createMock(originalClassName: IRequest::class),
			homePage: $homePage,
			scope: $this->scope(administers: true),
		);
	}//end controller()
	/**
	 * A portal admin scope that answers $administers for the asked slug.
	 *
	 * @param bool $administers Whether the user administers the portal.
	 *
	 * @return PortalAdminScope The scope.
	 */
	private function scope(bool $administers): PortalAdminScope {
		$scope = $this->getMockBuilder(className: PortalAdminScope::class)
			->disableOriginalConstructor()
			->onlyMethods(['mayAdministerSlug'])
			->getMock();
		$scope->method('mayAdministerSlug')->with('wilgenboom')->willReturn($administers);

		return $scope;
	}//end scope()

}//end class
