<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Signin
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Signin;

use OCA\Portaliq\Kernel\Contracts\BrokerLoginInterface;
use OCA\Portaliq\Service\OidcStateStoreService;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalSessionService;

/**
 * A DigiD, eHerkenning or eIDAS login through integriq's broker, from the
 * start redirect to the minted portal session (signin-integriq-broker-login).
 *
 * The start binds the login to one organisation and one provider in a
 * single-use state row. The completion consumes that row, redeems the code
 * over the authenticated exchange, checks every claim it acts on, and mints
 * the same portal session the OIDC callback mints. Every failure answers
 * null, so the caller cannot tell one cause from another and neither can the
 * visitor.
 *
 * @spec openspec/specs/portal-broker-envelope-login/spec.md
 */
class BrokerLogin implements BrokerLoginInterface {

	/**
	 * The trust level asked of integriq. Integriq maps the login it actually
	 * got to the envelope's `trust`, and that answer is what the session gets.
	 */
	private const REQUESTED_TRUST = 'substantial';

	/**
	 * Constructor.
	 *
	 * @param OrganisationLoginConfig $orgConfig  The organisation's route and broker settings.
	 * @param OidcStateStoreService           $stateStore The single-use state rows.
	 * @param BrokerExchangeClient            $exchange   Redeems the code.
	 * @param PortalAccountService            $accounts   Finds or creates the portal account.
	 * @param PortalSessionService            $session    Mints the portal bearer.
	 * @param BrokerEnvelopeCheck             $envelopes  Checks the envelope's claims.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly OrganisationLoginConfig $orgConfig,
		private readonly OidcStateStoreService $stateStore,
		private readonly BrokerExchangeClient $exchange,
		private readonly PortalAccountService $accounts,
		private readonly PortalSessionService $session,
		private readonly BrokerEnvelopeCheck $envelopes = new BrokerEnvelopeCheck(),
	) {
	}//end __construct()

	/**
	 * The address to send the browser to, or null when this organisation does
	 * not route this provider to a complete broker.
	 *
	 * @param string $org         The organisation slug.
	 * @param string $provider    The provider.
	 * @param string $returnTo    The portal path to land on once signed in.
	 * @param string $callbackUrl Portaliq's absolute broker callback address.
	 * @param string $portal      The slug of the portal the login is started on, or ''; the session is bound to it.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	public function start(string $org, string $provider, string $returnTo, string $callbackUrl, string $portal = ''): ?string {
		// Asked first, before any secret-bearing read: an OIDC-routed
		// provider cannot be started on this route.
		if ($this->orgConfig->loginRouteFor(orgSlug: $org, provider: $provider) !== BrokerLoginRoute::ROUTE_BROKER) {
			return null;
		}

		$broker = $this->orgConfig->resolveBrokerConfig(orgSlug: $org, provider: $provider);
		if ($broker === null) {
			return null;
		}

		$state = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
		if ($this->stateStore->createBroker(state: $state, org: $org, provider: $provider, returnTo: $returnTo, portal: $portal) === false) {
			return null;
		}

		$query = $this->startQuery(request: compact('org', 'provider', 'callbackUrl'), consumerId: $broker['consumerId'], state: $state);

		return $this->withQuery(startUrl: $broker['startUrl'], query: $query);
	}//end start()

	/**
	 * The query string that starts a broker login.
	 *
	 * @param array<string, string> $request    The organisation, provider and callback URL.
	 * @param string                $consumerId The consumer the broker knows this portal by.
	 * @param string                $state      The login state.
	 *
	 * @return string The query string.
	 */
	private function startQuery(array $request, string $consumerId, string $state): string {
		return http_build_query(
			[
				'organisation' => $request['org'],
				'provider' => $request['provider'],
				'trust' => self::REQUESTED_TRUST,
				'consumer' => $consumerId,
				// Integriq's name for it (digid-eherkenning-auth-adapter
				// REQ-IDP-001). It hands the same name back to the callback.
				'relayState' => $state,
				'returnUrl' => $request['callbackUrl'],
			],
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}//end startQuery()

	/**
	 * The broker's start address with the query appended.
	 *
	 * @param string $startUrl The broker's start address.
	 * @param string $query    The encoded query.
	 *
	 * @return string
	 */
	private function withQuery(string $startUrl, string $query): string {
		$separator = '?';
		if (str_contains($startUrl, '?') === true) {
			$separator = '&';
		}

		return $startUrl . $separator . $query;
	}//end withQuery()

	/**
	 * Complete a login: the minted bearer and where to land, or null when no
	 * state row of this route was spent.
	 *
	 * A failure after the row is spent answers an empty token with the row's
	 * return address, so the failure message shows on the portal the login
	 * started from (portal-broker-login-keeps-the-portal). The reason is
	 * still not told.
	 *
	 * @param string $state The relay state integriq handed back.
	 * @param string $code  The one-time code.
	 *
	 * @return array{token: string, returnTo: string}|null
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-envelope-becomes-an-ordinary-portal-session-req-bel-005
	 */
	public function complete(string $state, string $code): ?array {
		if ($state === '' || $code === '') {
			return null;
		}

		// Consumed first, so a replayed callback finds a used row and ends
		// here (REQ-BEL-003); a row written for the OIDC route ends here too.
		$pending = $this->stateStore->consume(state: $state);
		if ($pending === null || $pending['route'] !== BrokerLoginRoute::ROUTE_BROKER) {
			return null;
		}

		$returnTo = (string)$pending['returnTo'];
		$claims   = $this->redeem(pending: $pending, code: $code);
		if ($claims === null) {
			return ['token' => '', 'returnTo' => $returnTo];
		}

		$token = $this->mint(pending: $pending, claims: $claims);
		if ($token === null) {
			return ['token' => '', 'returnTo' => $returnTo];
		}

		return ['token' => $token, 'returnTo' => $returnTo];
	}//end complete()

	/**
	 * Redeem the code and check the envelope's claims against the state row.
	 *
	 * @param array<string, string|bool> $pending The consumed state row.
	 * @param string                $code    The one-time code.
	 *
	 * @return array{sub: string, provider: string, trust: string, audience: string, attributes?: array<string, string>}|null
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eherkenning-sign-in-is-a-business-sign-in-req-see-001
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eidas-sign-in-is-a-visitor-from-another-eu-country-req-see-002
	 */
	private function redeem(array $pending, string $code): ?array {
		$broker = $this->orgConfig->resolveBrokerConfig(orgSlug: $pending['org'], provider: $pending['provider']);
		if ($broker === null) {
			return null;
		}

		$envelope = $this->exchange->redeem(
			exchangeUrl: $broker['exchangeUrl'],
			consumerId: $broker['consumerId'],
			secret: $broker['secret'],
			code: $code
		);
		if ($envelope === null) {
			return null;
		}

		$claims = $this->envelopes->check(
			envelope: $envelope,
			consumerId: $broker['consumerId'],
			org: $pending['org'],
			provider: $pending['provider'],
			now: time()
		);
		if ($claims === null) {
			return null;
		}

		return $claims + ['audience' => $broker['audience']];
	}//end redeem()

	/**
	 * The envelope as an ordinary portal session (design D6): the provider is
	 * the identity type, the subject the identity reference, the preset's
	 * audience the audience, and integriq's trust the session's trust.
	 *
	 * @param array<string, string|bool> $pending The consumed state row.
	 * @param array<string, mixed>  $claims  The checked claims plus the audience.
	 *
	 * @return string|null The bearer.
	 */
	private function mint(array $pending, array $claims): ?string {
		// The broker supplies no e-mail address, so no waiting account is
		// claimed by address: only the identity reference matches.
		$account = $this->accounts->findOrCreate(
			identity: ['identityType' => $claims['provider'], 'identityRef' => $claims['sub'], 'organisation' => $pending['org']],
			proposal: ['audience' => $claims['audience']]
		);
		if ($account === null) {
			return null;
		}

		// The account's own audience wins over the preset's (the-account-names-
		// the-audience-and-the-company): an employer an app invited stays one.
		$audience = (string)($account['audience'] ?? $claims['audience']);
		// The way in names the Beveiliging card's sentence (REQ-IPP-007). It is
		// not `provider`: that one picks the OIDC sign-out and the mandate party.
		$account = ['subjectRef' => (string)$account['subjectRef'], 'audience' => $audience];
		$login   = self::loginOf(pending: $pending, claims: $account + $claims);
		$issued  = $this->session->issueBrokerSession(login: $login, wayIn: (string)$claims['provider']);
		if ($issued === null) {
			return null;
		}

		return (string)$issued['token'];
	}//end mint()

	/**
	 * The session a broker login asks for: the account, the org, the trust,
	 * read access for the audience, the disclosed attributes and the portal
	 * the login started on (portal-scoping-and-auth Task 4).
	 *
	 * @param array<string, string|bool> $pending The consumed state row.
	 * @param array<string, mixed>       $claims  The checked claims with the account's subjectRef and audience.
	 *
	 * @return array<string, mixed> The subjectRef, audience, organisation, trust, roles, attributes and portal.
	 */
	private static function loginOf(array $pending, array $claims): array {
		return [
			'subjectRef' => $claims['subjectRef'],
			'audience' => $claims['audience'],
			'organisation' => (string)$pending['org'],
			'trust' => (string)$claims['trust'],
			'roles' => [$claims['audience'] . ':read'],
			'attributes' => (array)($claims['attributes'] ?? []),
			'portal' => (string)($pending['portal'] ?? ''),
		];
	}//end loginOf()
}//end class
