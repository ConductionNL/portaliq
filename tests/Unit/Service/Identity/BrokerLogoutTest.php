<?php

/**
 * Tests for the identity broker's sign-out address.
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

use OCA\Portaliq\Kernel\Contracts\OidcClientServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationConfigServiceInterface;
use OCA\Portaliq\Service\Identity\BrokerLogout;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

/**
 * BrokerLogout: the end-session address with the client and the way back,
 * or '' when there is no broker to sign out of.
 */
class BrokerLogoutTest extends TestCase {

	/**
	 * Builds the sign-out over a provider config and a discovery document.
	 *
	 * @param array<string, mixed>|null $config     The provider's config, or null when none.
	 * @param array<string, mixed>|null $discovered The discovery document.
	 *
	 * @return BrokerLogout
	 */
	private function logout(?array $config, ?array $discovered): BrokerLogout {
		$orgConfig = $this->createMock(PortalOrganisationConfigServiceInterface::class);
		$orgConfig->method('resolveOidcConfig')->willReturn($config);
		$oidc = $this->createMock(OidcClientServiceInterface::class);
		$oidc->method('discover')->willReturn($discovered);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('getAbsoluteURL')->willReturnCallback(static fn (string $url): string => 'https://portal.example'.$url);

		return new BrokerLogout(orgConfig: $orgConfig, oidc: $oidc, urlGenerator: $urls);
	}//end logout()

	/**
	 * The end-session endpoint with the client id and the absolute way back, RFC 3986 encoded.
	 *
	 * @return void
	 */
	public function testUrlNamesTheClientAndTheWayBack(): void {
		$url = $this->logout(
			config: ['issuer' => 'https://id.example', 'clientId' => 'portal one'],
			discovered: ['end_session_endpoint' => 'https://id.example/logout']
		)->url(subject: ['provider' => 'digid', 'organisation' => 'org'], returnTo: '/site?portal=x');

		$this->assertSame(
			expected: 'https://id.example/logout?client_id=portal%20one&post_logout_redirect_uri=https%3A%2F%2Fportal.example%2Fsite%3Fportal%3Dx',
			actual: $url
		);
	}//end testUrlNamesTheClientAndTheWayBack()

	/**
	 * An endpoint that already has a query gets the parameters after an ampersand.
	 *
	 * @return void
	 */
	public function testUrlJoinsAnExistingQuery(): void {
		$url = $this->logout(
			config: ['issuer' => 'https://id.example', 'clientId' => 'p'],
			discovered: ['end_session_endpoint' => 'https://id.example/logout?realm=a']
		)->url(subject: ['provider' => 'digid'], returnTo: '/');

		$this->assertStringStartsWith(prefix: 'https://id.example/logout?realm=a&client_id=p&', string: $url);
	}//end testUrlJoinsAnExistingQuery()

	/**
	 * No provider, an e-mail link session, no config or no end-session endpoint: no sign-out address.
	 *
	 * @return void
	 */
	public function testNoBrokerIsNoUrl(): void {
		$full = ['issuer' => 'https://id.example', 'clientId' => 'p'];
		$end  = ['end_session_endpoint' => 'https://id.example/logout'];
		$this->assertSame(expected: '', actual: $this->logout(config: $full, discovered: $end)->url(subject: [], returnTo: '/'));
		$this->assertSame(expected: '', actual: $this->logout(config: $full, discovered: $end)->url(subject: ['provider' => 'email-link'], returnTo: '/'));
		$this->assertSame(expected: '', actual: $this->logout(config: null, discovered: $end)->url(subject: ['provider' => 'digid'], returnTo: '/'));
		$this->assertSame(expected: '', actual: $this->logout(config: $full, discovered: null)->url(subject: ['provider' => 'digid'], returnTo: '/'));
		$this->assertSame(expected: '', actual: $this->logout(config: $full, discovered: ['end_session_endpoint' => ''])->url(subject: ['provider' => 'digid'], returnTo: '/'));
	}//end testNoBrokerIsNoUrl()
}//end class
