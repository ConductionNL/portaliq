<?php

/**
 * Tests for where a sign-in sends the visitor back to.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\SiteReturnAddressInterface;
use OCA\Portaliq\Service\Identity\SignInReturn;
use OCP\AppFramework\Http;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * SignInReturn: the portal's own address, an accepted return address, the
 * broker redirect and the OIDC callback.
 */
class SignInReturnTest extends TestCase {

	/**
	 * The URL generator, answering each route with a readable path.
	 *
	 * @var IURLGenerator&MockObject
	 */
	private IURLGenerator $urls;

	/**
	 * The site's return-address check.
	 *
	 * @var SiteReturnAddressInterface&MockObject
	 */
	private SiteReturnAddressInterface $returns;

	/**
	 * The class under test.
	 *
	 * @var SignInReturn
	 */
	private SignInReturn $signInReturn;

	/**
	 * Builds the class with a URL generator that names each route.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->urls = $this->createMock(IURLGenerator::class);
		$this->urls->method('linkToRoute')->willReturnCallback(
			static fn (string $route, array $params=[]): string => '/'.$route.($params === [] ? '' : '?'.http_build_query($params))
		);
		$this->urls->method('linkToRouteAbsolute')->willReturnCallback(
			static fn (string $route): string => 'https://portal.example/'.$route
		);
		$this->returns      = $this->createMock(SiteReturnAddressInterface::class);
		$this->signInReturn = new SignInReturn(urlGenerator: $this->urls, siteReturnAddress: $this->returns);
	}//end setUp()

	/**
	 * The portal's own address is the public site route.
	 *
	 * @return void
	 */
	public function testPortalIsTheSiteRoute(): void {
		$this->assertSame(expected: '/portaliq.portalPage.site', actual: $this->signInReturn->portal());
	}//end testPortalIsTheSiteRoute()

	/**
	 * A requested return address is only what the site's check accepts under the portal's path.
	 *
	 * @return void
	 */
	public function testSiteAsksTheReturnCheckWithThePortalPath(): void {
		$this->returns->expects($this->once())
			->method('accept')
			->with('https://evil.example/', '/portaliq.portalPage.site')
			->willReturn('');

		$this->assertSame(expected: '', actual: $this->signInReturn->site(returnTo: 'https://evil.example/'));
	}//end testSiteAsksTheReturnCheckWithThePortalPath()

	/**
	 * An accepted return address wins; else the portal with its slug; else the bare portal.
	 *
	 * @return void
	 */
	public function testAddressPrefersTheReturnThenThePortalSlug(): void {
		$this->assertSame(expected: '/back', actual: $this->signInReturn->address(siteReturn: '/back', site: ['slug' => 'x']));
		$this->assertSame(
			expected: '/portaliq.portalPage.site?portal=mijn%20commonground',
			actual: $this->signInReturn->address(siteReturn: '', site: ['slug' => 'mijn commonground'])
		);
		$this->assertSame(expected: '/portaliq.portalPage.site', actual: $this->signInReturn->address(siteReturn: '', site: null));
		$this->assertSame(expected: '/portaliq.portalPage.site', actual: $this->signInReturn->address(siteReturn: '', site: ['slug' => '']));
	}//end testAddressPrefersTheReturnThenThePortalSlug()

	/**
	 * The broker redirect carries the organisation and provider, and the slug and return only when there are.
	 *
	 * @return void
	 */
	public function testToBrokerCarriesOnlyWhatIsThere(): void {
		$full = $this->signInReturn->toBroker(org: 'org-1', provider: 'digid', siteReturn: '/mijn', site: ['slug' => 'mijn-commonground']);
		$this->assertSame(expected: Http::STATUS_FOUND, actual: $full->getStatus());
		$this->assertSame(
			expected: '/portaliq.brokerSession.start?org=org-1&provider=digid&portal=mijn-commonground&returnTo=%2Fmijn',
			actual: $full->getRedirectURL()
		);

		$bare = $this->signInReturn->toBroker(org: 'org-1', provider: 'digid', siteReturn: '', site: null);
		$this->assertSame(expected: '/portaliq.brokerSession.start?org=org-1&provider=digid', actual: $bare->getRedirectURL());
	}//end testToBrokerCarriesOnlyWhatIsThere()

	/**
	 * A pending sign-in returns to its own address, or to the portal without one.
	 *
	 * @return void
	 */
	public function testPendingReturnsToItsAddressOrThePortal(): void {
		$this->assertSame(expected: '/mijn/zaken', actual: $this->signInReturn->pending(pending: ['returnTo' => '/mijn/zaken']));
		$this->assertSame(expected: '/portaliq.portalPage.site', actual: $this->signInReturn->pending(pending: ['returnTo' => '']));
	}//end testPendingReturnsToItsAddressOrThePortal()

	/**
	 * The OIDC callback is the absolute session callback route.
	 *
	 * @return void
	 */
	public function testOidcRedirectUriIsAbsolute(): void {
		$this->assertSame(
			expected: 'https://portal.example/portaliq.session.oidcCallback',
			actual: $this->signInReturn->oidcRedirectUri()
		);
	}//end testOidcRedirectUriIsAbsolute()
}//end class
