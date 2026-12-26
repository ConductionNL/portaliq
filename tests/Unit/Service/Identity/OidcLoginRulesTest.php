<?php

/**
 * Tests for the small rules an OIDC sign-in follows.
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

use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Identity\OidcLoginRules;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * OidcLoginRules: which portal accepts the provider, the login state, the
 * verified address, the silent prompt and the portal's organisation.
 */
class OidcLoginRulesTest extends TestCase {

	/**
	 * A portal that names its issuer and client.
	 */
	private const NAMED = [
		'slug'           => 'mijn-commonground',
		'authentication' => ['oidc' => ['issuer' => 'https://id.example', 'clientId' => 'portal']],
	];

	/**
	 * The portal resolver.
	 *
	 * @var PortalResolverInterface&MockObject
	 */
	private PortalResolverInterface $portals;

	/**
	 * The class under test.
	 *
	 * @var OidcLoginRules
	 */
	private OidcLoginRules $rules;

	/**
	 * Builds the rules over a mocked resolver.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->portals = $this->createMock(PortalResolverInterface::class);
		$this->rules   = new OidcLoginRules(portals: $this->portals);
	}//end setUp()

	/**
	 * Without a portal any provider is fine; a portal that names one accepts only that one.
	 *
	 * @return void
	 */
	public function testPortalAcceptsOnlyTheProviderItNames(): void {
		$this->assertTrue($this->rules->portalAccepts(site: null, config: []));
		$this->assertTrue($this->rules->portalAccepts(site: ['slug' => 'open'], config: ['issuer' => 'https://other.example']));
		$this->assertTrue($this->rules->portalAccepts(site: self::NAMED, config: ['issuer' => 'https://id.example', 'clientId' => 'portal']));
		$this->assertFalse($this->rules->portalAccepts(site: self::NAMED, config: ['issuer' => 'https://other.example', 'clientId' => 'portal']));
		$this->assertFalse($this->rules->portalAccepts(site: self::NAMED, config: ['issuer' => 'https://id.example', 'clientId' => 'other']));
	}//end testPortalAcceptsOnlyTheProviderItNames()

	/**
	 * A start without a portal passes; an unknown portal refuses; a known one decides itself.
	 *
	 * @return void
	 */
	public function testStartPortalAcceptsResolvesThePendingPortal(): void {
		$request = $this->createMock(IRequest::class);
		$this->portals->method('resolve')->willReturnCallback(
			static fn (IRequest $request, string $portalSlug): ?array => $portalSlug === 'mijn-commonground' ? self::NAMED : null
		);

		$this->assertTrue($this->rules->startPortalAccepts(request: $request, pending: ['portal' => ''], config: []));
		$this->assertTrue($this->rules->startPortalAccepts(request: $request, pending: [], config: []));
		$this->assertFalse($this->rules->startPortalAccepts(request: $request, pending: ['portal' => 'gone'], config: []));
		$this->assertTrue(
			$this->rules->startPortalAccepts(
				request: $request,
				pending: ['portal' => 'mijn-commonground'],
				config: ['issuer' => 'https://id.example', 'clientId' => 'portal']
			)
		);
		$this->assertFalse($this->rules->startPortalAccepts(request: $request, pending: ['portal' => 'mijn-commonground'], config: ['issuer' => 'x']));
	}//end testStartPortalAcceptsResolvesThePendingPortal()

	/**
	 * Only a pending OIDC route with a code verifier is a login state.
	 *
	 * @return void
	 */
	public function testIsLoginStateNeedsTheOidcRouteAndAVerifier(): void {
		$this->assertFalse($this->rules->isLoginState(pending: null));
		$this->assertTrue($this->rules->isLoginState(pending: ['route' => 'oidc', 'codeVerifier' => 'v']));
		$this->assertFalse($this->rules->isLoginState(pending: ['route' => 'oidc', 'codeVerifier' => '']));
		$this->assertFalse($this->rules->isLoginState(pending: ['route' => 'broker', 'codeVerifier' => 'v']));
	}//end testIsLoginStateNeedsTheOidcRouteAndAVerifier()

	/**
	 * The address counts only when the provider verified it, as a boolean or the string 'true'.
	 *
	 * @return void
	 */
	public function testVerifiedEmailOnlyWhenVerified(): void {
		$this->assertSame(expected: 'a@example.org', actual: $this->rules->verifiedEmail(claims: ['email' => 'a@example.org', 'email_verified' => true]));
		$this->assertSame(expected: 'a@example.org', actual: $this->rules->verifiedEmail(claims: ['email' => 'a@example.org', 'email_verified' => 'true']));
		$this->assertSame(expected: '', actual: $this->rules->verifiedEmail(claims: ['email' => 'a@example.org', 'email_verified' => false]));
		$this->assertSame(expected: '', actual: $this->rules->verifiedEmail(claims: ['email' => 'a@example.org', 'email_verified' => 1]));
		$this->assertSame(expected: '', actual: $this->rules->verifiedEmail(claims: ['email' => 'a@example.org']));
		$this->assertSame(expected: '', actual: $this->rules->verifiedEmail(claims: ['email' => ['a@example.org'], 'email_verified' => true]));
	}//end testVerifiedEmailOnlyWhenVerified()

	/**
	 * A silent start asks the broker for prompt none; otherwise no prompt.
	 *
	 * @return void
	 */
	public function testBrokerPromptIsNoneOnlyWhenSilent(): void {
		$this->assertSame(expected: 'none', actual: $this->rules->brokerPrompt(silent: '1'));
		$this->assertSame(expected: '', actual: $this->rules->brokerPrompt(silent: '0'));
		$this->assertSame(expected: '', actual: $this->rules->brokerPrompt(silent: ''));
	}//end testBrokerPromptIsNoneOnlyWhenSilent()

	/**
	 * The portal's organisation, trimmed, or '' when it names none as text.
	 *
	 * @return void
	 */
	public function testOrganisationOfIsTrimmedText(): void {
		$this->assertSame(expected: 'org-1', actual: $this->rules->organisationOf(site: ['organisation' => ' org-1 ']));
		$this->assertSame(expected: '', actual: $this->rules->organisationOf(site: ['organisation' => 42]));
		$this->assertSame(expected: '', actual: $this->rules->organisationOf(site: null));
	}//end testOrganisationOfIsTrimmedText()
}//end class
