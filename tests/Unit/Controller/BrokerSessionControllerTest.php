<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Controller
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\BrokerSessionController;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\Signin\BrokerLogin;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Signin\SiteReturnAddress;

/**
 * T04 and T08: the broker start and callback endpoints.
 *
 * @spec openspec/specs/portal-broker-envelope-login/spec.md
 */
class BrokerSessionControllerTest extends TestCase {


	/**
	 * The controller over a login double.
	 *
	 * @param BrokerLogin         $login   The login.
	 * @param PortalResolver|null $portals The portal resolver.
	 *
	 * @return BrokerSessionController
	 */
	private function controller(BrokerLogin $login, ?PortalResolver $portals = null): BrokerSessionController {
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRoute')->willReturnCallback(
			static fn (string $name): string => $name === 'portaliq.portalPage.site' ? '/apps/portaliq/site' : '/apps/portaliq/portal'
		);
		$urls->method('linkToRouteAbsolute')->willReturn('https://portal.example/apps/portaliq/portal/api/session/broker/callback');
		$urls->method('getAbsoluteURL')->willReturnCallback(static fn (string $path): string => 'https://portal.example' . $path);

		return new BrokerSessionController(
			$this->createMock(IRequest::class),
			$login,
			$urls,
			($portals ?? $this->createMock(PortalResolver::class)),
			new SiteReturnAddress(
				portalResolver: $this->createMock(originalClassName: PortalResolverInterface::class),
				request: $this->createMock(originalClassName: IRequest::class)
			)
		);
	}//end controller()


	/**
	 * A login double answering the given start and completion.
	 *
	 * @param string|null                $start    What start() answers.
	 * @param array<string, string>|null $complete What complete() answers.
	 *
	 * @return BrokerLogin
	 */
	private function login(?string $start = null, ?array $complete = null): BrokerLogin {
		$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
		$login->method('start')->willReturn($start);
		$login->method('complete')->willReturn($complete);
		return $login;
	}//end login()


	/**
	 * T04: the start resolves the organisation from the portal the public site
	 * names, and redirects to integriq.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testStartResolvesOrganisationFromPortal(): void {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturn(['slug' => 'venray', 'organisation' => 'gemeente-x']);
		$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
		$login->expects($this->once())->method('start')
			// The resolved portal's slug binds the session the callback mints
			// (portal-scoping-and-auth Task 4).
			->with('gemeente-x', 'digid', '/apps/portaliq/site?portal=venray', 'https://portal.example/apps/portaliq/portal/api/session/broker/callback', 'venray')
			->willReturn('https://integriq.example/idp/start?state=s');

		$response = $this->controller(login: $login, portals: $portals)->start(provider: 'digid', portal: 'venray');

		$this->assertSame(Http::STATUS_FOUND, $response->getStatus());
		$this->assertSame('https://integriq.example/idp/start?state=s', $response->getRedirectURL());
	}//end testStartResolvesOrganisationFromPortal()


	/**
	 * A login started on the public site returns to the page it came from,
	 * and an address outside the site route to the site's own address.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 */
	public function testStartKeepsTheSitePageToReturnTo(): void {
		$cases = [
			'/apps/portaliq/site?portal=venray&route=/mijn' => '/apps/portaliq/site?portal=venray&route=/mijn',
			'//evil.example/x' => '/apps/portaliq/site',
		];
		foreach ($cases as $returnTo => $kept) {
			$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
			$login->expects($this->once())->method('start')
				->with('gemeente-x', 'digid', $kept, $this->anything())
				->willReturn('https://integriq.example/idp/start?state=s');

			$this->controller(login: $login)->start(org: 'gemeente-x', provider: 'digid', returnTo: $returnTo);
		}
	}//end testStartKeepsTheSitePageToReturnTo()


	/**
	 * portal-broker-login-keeps-the-portal: a login started from a portal
	 * returns to that portal's own address. Only the slug of the portal the
	 * resolver found is echoed, URL-encoded; an unknown portal returns to the
	 * plain site address.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-broker-login-keeps-the-portal/specs/portal-broker-envelope-login/spec.md
	 */
	public function testALoginStartedFromAPortalReturnsToIt(): void {
		$cases = [
			'wilgenboom' => [['slug' => 'wilgenboom', 'organisation' => 'gemeente-x'], '/apps/portaliq/site?portal=wilgenboom'],
			'de school' => [['slug' => 'de school&x=1', 'organisation' => 'gemeente-x'], '/apps/portaliq/site?portal=de%20school%26x%3D1'],
			'"><script>' => [['slug' => 'default', 'organisation' => 'gemeente-x'], '/apps/portaliq/site?portal=default'],
			'no-such-portal' => [null, '/apps/portaliq/site'],
		];
		foreach ($cases as $asked => [$resolved, $returnTo]) {
			$portals = $this->createMock(PortalResolver::class);
			$portals->method('resolve')->willReturn($resolved);
			$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
			$login->expects($this->once())->method('start')
				->with('gemeente-x', 'digid', $returnTo, $this->anything())
				->willReturn('https://integriq.example/idp/start?relayState=s');

			$this->controller(login: $login, portals: $portals)->start(org: 'gemeente-x', provider: 'digid', portal: (string)$asked);
		}
	}//end testALoginStartedFromAPortalReturnsToIt()


	/**
	 * portal-broker-login-keeps-the-portal: a failed start or callback lands
	 * on the portal the login started from, still with the one failure
	 * fragment. A stored address that is not a path on this server is not
	 * followed.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-broker-login-keeps-the-portal/specs/portal-broker-envelope-login/spec.md
	 */
	public function testAFailedLoginLandsOnThePortalItStartedFrom(): void {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturn(['slug' => 'wilgenboom', 'organisation' => 'gemeente-x']);
		$start = $this->controller(login: $this->login(), portals: $portals)->start(provider: 'digid', portal: 'wilgenboom');
		$this->assertSame('https://portal.example/apps/portaliq/site?portal=wilgenboom#signin=failed', $start->getRedirectURL());

		$spent = ['token' => '', 'returnTo' => '/apps/portaliq/site?portal=wilgenboom'];
		$callback = $this->controller(login: $this->login(complete: $spent))->callback(relayState: 's', code: 'c');
		$this->assertSame('https://portal.example/apps/portaliq/site?portal=wilgenboom#signin=failed', $callback->getRedirectURL());

		$elsewhere = ['token' => '', 'returnTo' => '//evil.example/x'];
		$callback = $this->controller(login: $this->login(complete: $elsewhere))->callback(relayState: 's', code: 'c');
		$this->assertSame('https://portal.example/apps/portaliq/site#signin=failed', $callback->getRedirectURL());
	}//end testAFailedLoginLandsOnThePortalItStartedFrom()


	/**
	 * portal-broker-login-keeps-the-portal: integriq hands the relay state
	 * back as `relayState`; `state` is still read when that is absent.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-broker-login-keeps-the-portal/specs/portal-broker-envelope-login/spec.md
	 */
	public function testTheCallbackReadsIntegriqsRelayState(): void {
		foreach ([['relayState' => 'r-1', 'state' => ''], ['relayState' => '', 'state' => 'r-1'], ['relayState' => 'r-1', 'state' => 'other']] as $args) {
			$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
			$login->expects($this->once())->method('complete')->with('r-1', 'c')->willReturn(null);

			$this->controller(login: $login)->callback(state: $args['state'], code: 'c', relayState: $args['relayState']);
		}
	}//end testTheCallbackReadsIntegriqsRelayState()


	/**
	 * T08: a refused start, a refused callback and a callback with nothing in
	 * it all land on the same place, with no reason.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-a-failed-login-returns-to-the-login-screen-without-a-reason-req-bel-006
	 */
	public function testEveryFailureLandsOnTheSameFragment(): void {
		$controller = $this->controller(login: $this->login());
		$answers = [
			$controller->start(org: 'gemeente-x', provider: 'digid'),
			$controller->start(org: 'unknown', provider: 'nope'),
			$controller->callback(state: 's', code: 'c'),
			$controller->callback(),
		];

		foreach ($answers as $response) {
			$this->assertSame(Http::STATUS_FOUND, $response->getStatus());
			$this->assertSame('https://portal.example/apps/portaliq/site#signin=failed', $response->getRedirectURL());
		}
	}//end testEveryFailureLandsOnTheSameFragment()


	/**
	 * T07: a completed login lands on the page it started from, with the
	 * bearer in the fragment only.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-envelope-becomes-an-ordinary-portal-session-req-bel-005
	 */
	public function testACompletedLoginCarriesTheBearerInTheFragment(): void {
		$response = $this->controller(login: $this->login(complete: ['token' => 'a.b c', 'returnTo' => '/apps/portaliq/site']))->callback(state: 's', code: 'c');

		$this->assertSame('https://portal.example/apps/portaliq/site#token=a.b%20c', $response->getRedirectURL());
		// REQ-SEE-003: the bearer is in the fragment only; no query parameter holds it.
		parse_str((string)parse_url($response->getRedirectURL(), PHP_URL_QUERY), $query);
		$this->assertArrayNotHasKey('token', $query);
	}//end testACompletedLoginCarriesTheBearerInTheFragment()


	/**
	 * site-reaches-portal-parity REQ-SRP-049: a login that names no page, and
	 * every failure, lands on the site, never on the retired `/portal`.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-reaches-portal-parity/specs/site-portal-parity/spec.md#requirement-the-server-must-link-to-the-site-directly-req-srp-049
	 */
	public function testLoginsAndFailuresLandOnTheSiteNotThePortal(): void {
		$done = $this->controller(login: $this->login(complete: ['token' => 't', 'returnTo' => '']))->callback(state: 's', code: 'c');
		$this->assertSame('https://portal.example/apps/portaliq/site#token=t', $done->getRedirectURL());

		$failed = $this->controller(login: $this->login())->callback(state: 's', code: 'c');
		$this->assertSame('https://portal.example/apps/portaliq/site#signin=failed', $failed->getRedirectURL());
		$this->assertStringNotContainsString('/apps/portaliq/portal', $failed->getRedirectURL());
	}//end testLoginsAndFailuresLandOnTheSiteNotThePortal()


	/**
	 * A resolved portal that names no organisation starts the login for none.
	 *
	 * @return void
	 */
	public function testAPortalWithoutAnOrganisationStartsForNone(): void {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturn(['slug' => 'venray', 'organisation' => null]);
		$login = $this->getMockBuilder(BrokerLogin::class)->disableOriginalConstructor()->onlyMethods(['start', 'complete'])->getMock();
		$login->expects($this->once())->method('start')
			->with('', 'digid', '/apps/portaliq/site?portal=venray', $this->anything(), 'venray')
			->willReturn(null);

		$response = $this->controller(login: $login, portals: $portals)->start(provider: 'digid', portal: 'venray');

		$this->assertSame('https://portal.example/apps/portaliq/site?portal=venray#signin=failed', $response->getRedirectURL());
	}//end testAPortalWithoutAnOrganisationStartsForNone()
}//end class
