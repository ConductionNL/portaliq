<?php

/**
 * Portaliq Portal Auth Middleware
 *
 * Guards every controller that implements the PortalProtected marker: before the
 * controller runs it requires a valid bearer session. A missing / invalid bearer
 * throws PortalUnauthorizedException, converted here to a 401 — so a protected
 * method can never execute without an authenticated subject (fail-closed;
 * ADR-005). This is purely the gate; the guarded controller re-derives the
 * subject itself. Public auth-edge endpoints do not implement the marker and are
 * left untouched.
 *
 * portal-page-provisioning adds an ANONYMOUS-ALLOWED branch: when no bearer
 * resolves, before throwing, the gate checks
 * `PortalContributionRegistry::aggregateAnonymous()` for an entry matching the
 * request — a matching `anonymous: true`, `type: create` action for `create()`'s
 * exact `(register, schema)`, or "any anonymous entry exists at all" for
 * `index()` — and lets the request through when one matches. Every other
 * method, and every request that matches nothing, is gated EXACTLY as before —
 * the bearer-required default is unchanged for any entry that never opts in.
 *
 * @category Middleware
 * @package  OCA\Portaliq\Middleware
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 */

declare(strict_types=1);

namespace OCA\Portaliq\Middleware;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Auth\PortalReadOnlySessionException;
use OCA\Portaliq\Auth\PortalUnauthorizedException;
use OCA\Portaliq\Controller\PortalIntakeController;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IL10N;
use OCP\IRequest;
use Throwable;

/**
 * Fail-closed bearer guard for PortalProtected controllers, with an
 * additive anonymous-allowed branch (portal-page-provisioning).
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-signed-in-portal-session-must-be-rate-limited-per-subject
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- the gate is where a read
 * without a session ends, so it is also where that read is counted per IP
 * (portal-subject-rate-limit); a second middleware would never see the
 * refusal this one answers first.
 */
class PortalAuthMiddleware extends Middleware {
	/**
	 * Controller methods the anonymous-allowed branch considers at all.
	 * Every other guarded method keeps the unconditional bearer-required
	 * default (no anonymous surface is defined for it in this change —
	 * `update`/endpoint `action` are explicitly out of scope, design.md).
	 */
	private const ANONYMOUS_ELIGIBLE_METHODS = ['index', 'create'];

	/**
	 * Read-only methods of a guarded controller that answer without a session.
	 *
	 * The intake catalogue and the address lookup serve public data (the
	 * published catalogue, street and town from the BAG), are rate limited per
	 * client by their own `#[AnonRateLimit]`, and are what a signed-out
	 * visitor needs to start a form (decision 25 Nov 2026 21:50 CET). The
	 * form render joins them (decision 28 Nov 2026, REQ-IPS-002): it has its
	 * own `#[AnonRateLimit]` and decides per binding what a session needs,
	 * so a signed-out visitor of a form that asks a sign-in reads the
	 * sign-in message and its fee instead of a bare 401. The submit joins
	 * the render on the same terms (public-form-submit-without-sign-in): it
	 * has its own `#[AnonRateLimit]` and runs the same per-binding sign-in
	 * gate, so a public form takes a visitor's answers and a form that asks a
	 * sign-in still answers 401 `sign_in_required`; the destination guard
	 * already refuses a published binding whose destination takes no
	 * anonymous write. The other intake methods keep the bearer gate.
	 *
	 * @var array<class-string, array<int, string>>
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/specs/portal-intake-payment/spec.md
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-public-form-takes-a-submit-without-a-session-req-pfs-001
	 */
	private const PUBLIC_READS = [
		PortalIntakeController::class => ['catalogue', 'address', 'form', 'submit'],
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request object.
	 * @param BearerSessionResolverInterface $session The session resolver.
	 * @param PortalContributionRegistryInterface $registry Resolves the anonymous-reachable
	 *                                             surface
	 *                                             (portal-page-provisioning).
	 * @param IL10N $l10n Localises the message of a refused staff action.
	 * @param PortalRateLimitInterface|null $rateLimit Counts a collection read without a session
	 *                                        per IP (portal-subject-rate-limit).
	 */
	public function __construct(
		private readonly IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly IL10N $l10n,
		private readonly ?PortalRateLimitInterface $rateLimit = null,
	) {
	}//end __construct()

	/**
	 * Require a valid bearer session before a protected controller runs,
	 * unless the request matches an explicitly anonymous-flagged entry
	 * (portal-page-provisioning). The guarded controller re-derives the
	 * subject itself (null on the anonymous path); this is purely the
	 * fail-closed gate.
	 *
	 * @param object $controller The controller being dispatched.
	 * @param string $methodName The method being invoked.
	 *
	 * @return void
	 *
	 * @throws PortalUnauthorizedException When no valid bearer session is
	 *                                     present AND no anonymous entry
	 *                                     matches the request.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 * @spec openspec/changes/archive/2026-11-28-intake-catalogue-and-address-without-sign-in/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/specs/portal-intake-payment/spec.md
	 */
	public function beforeController($controller, $methodName): void {
		if (($controller instanceof PortalProtected) === false) {
			return;
		}

		$authorization = $this->request->getHeader('Authorization');
		$subject = $this->session->resolveFromBearer($authorization);
		if ($subject !== null || $this->isPublicRead(controller: $controller, methodName: $methodName) === true) {
			return;
		}

		// A reference session reads its one case through the identity route
		// and nothing else (identity-ways-in-screens D2): every protected
		// route, and every write among them, refuses it with a 403. Checked
		// before the anonymous branch, so it cannot create where anonymous may.
		if ($this->session->resolveReferenceFromBearer($authorization) !== null) {
			throw new PortalReadOnlySessionException(message: 'A reference session reads one case only');
		}

		if ($this->anonymousEntryMatches(methodName: $methodName) === true) {
			return;
		}

		throw new PortalUnauthorizedException(message: 'No valid portal session');
	}//end beforeController()

	/**
	 * Whether the method is one of a guarded controller's public reads.
	 *
	 * @param object $controller The controller being dispatched.
	 * @param string $methodName The method being invoked.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-28-intake-catalogue-and-address-without-sign-in/specs/portal-intake-form/spec.md
	 */
	private function isPublicRead(object $controller, string $methodName): bool {
		foreach (self::PUBLIC_READS as $class => $methods) {
			if ($controller instanceof $class && in_array($methodName, $methods, true) === true) {
				return true;
			}
		}

		return false;
	}//end isPublicRead()

	/**
	 * Whether the current request matches an anonymous-flagged entry for the
	 * method being invoked (portal-page-provisioning). Fails closed to false
	 * on any method this change does not define an anonymous surface for,
	 * and on a `create()` request missing its `register`/`schema` route
	 * parameters.
	 *
	 * @param string $methodName The method being invoked.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 */
	private function anonymousEntryMatches(string $methodName): bool {
		if (in_array($methodName, self::ANONYMOUS_ELIGIBLE_METHODS, true) === false) {
			return false;
		}

		$aggregate = $this->registry->aggregateAnonymous();
		$contributions = (array)($aggregate['contributions'] ?? []);

		// Index(): any anonymous entry existing at all is enough — the
		// anonymous visitor's SPA needs the page layout (labels, richText,
		// field configs) before it can submit anything.
		if ($methodName === 'index') {
			return count($contributions) > 0;
		}

		return $this->anonymousCreateActionMatches(contributions: $contributions);
	}//end anonymousEntryMatches()

	/**
	 * Whether an anonymous `type: create` action matches the request's
	 * target `(register, schema)` — bound from the route's {register}/
	 * {schema} placeholders, the same shape
	 * `ContributionController::authorisedCreateAction()` matches for a
	 * bearer-authenticated subject. Fails closed to false when either route
	 * parameter is missing.
	 *
	 * @param array<int, array<string, mixed>> $contributions The anonymous-only contributions.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 */
	private function anonymousCreateActionMatches(array $contributions): bool {
		$target = [
			'register' => (string)$this->request->getParam('register', ''),
			'schema' => (string)$this->request->getParam('schema', ''),
		];
		if ($target['register'] === '' || $target['schema'] === '') {
			return false;
		}

		foreach ($contributions as $contribution) {
			if ($this->hasAnonymousCreateFor(contribution: $contribution, target: $target) === true) {
				return true;
			}
		}

		return false;
	}//end anonymousCreateActionMatches()

	/**
	 * Whether one contribution declares an anonymous create action for the
	 * request's register and schema.
	 *
	 * @param mixed                 $contribution One anonymous-only contribution.
	 * @param array<string, string> $target       The request's `register` and `schema`.
	 *
	 * @return bool
	 */
	private function hasAnonymousCreateFor(mixed $contribution, array $target): bool {
		foreach ((array)($contribution['actions'] ?? []) as $action) {
			if ($this->isAnonymousCreateFor(action: $action, target: $target) === true) {
				return true;
			}
		}

		return false;
	}//end hasAnonymousCreateFor()

	/**
	 * Whether an action is a `type: create` with `anonymous` exactly true for
	 * the request's exact register and schema.
	 *
	 * @param mixed                 $action The declared action.
	 * @param array<string, string> $target The request's `register` and `schema`.
	 *
	 * @return bool
	 */
	private function isAnonymousCreateFor(mixed $action, array $target): bool {
		return ($action['type'] ?? '') === 'create'
			&& ($action['anonymous'] ?? false) === true
			&& ($action['register'] ?? '') === $target['register']
			&& ($action['schema'] ?? '') === $target['schema'];
	}//end isAnonymousCreateFor()

	/**
	 * Convert a portal auth failure to a 401 JSON response, and a refused
	 * staff action to a 403.
	 *
	 * The staff controllers (news, newsletters, activities, events, …) call
	 * ActionAuthService::requireAction(), which throws OCSForbiddenException.
	 * They extend the plain Controller, not OCSController, so Nextcloud's
	 * OCSMiddleware rethrows it and, unhandled, it ends as a 500 page and an
	 * error-level log line for every signed-in user without the action. This
	 * maps it to a 403 with the ADR-050 error envelope: a localised
	 * `message` plus the `forbidden` slug that PollController and
	 * EmergencyPushController already return as `error`. Portaliq has no
	 * OCSController, so no OCS envelope is replaced.
	 *
	 * @param object $controller The controller being dispatched.
	 * @param string $methodName The method being invoked.
	 * @param \Throwable $exception The thrown exception.
	 *
	 * @return Response
	 *
	 * @throws Throwable Re-thrown when it is not a portal auth failure or a refused action.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-signed-in-portal-session-must-be-rate-limited-per-subject
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter) -- Middleware dictates
	 * the signature; the response depends only on the exception type, never on
	 * which `$controller` / `$methodName` threw it.
	 */
	public function afterException($controller, $methodName, \Throwable $exception): Response {
		if ($exception instanceof PortalUnauthorizedException) {
			// A collection read without a session keeps the tight limit per IP
			// (portal-subject-rate-limit): the endpoint's own attribute is
			// wide enough for the blocks of signed-in pages.
			$limited = null;
			if ($methodName === 'collection') {
				$limited = $this->rateLimit?->refusal(endpoint: 'collection', subject: null);
			}

			return $limited ?? new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		if ($exception instanceof PortalReadOnlySessionException) {
			return new JSONResponse(['error' => 'reference_session_reads_only'], Http::STATUS_FORBIDDEN);
		}

		if ($exception instanceof OCSForbiddenException) {
			return new JSONResponse(
				[
					'message' => $this->l10n->t('You are not allowed to do this. Ask an administrator for access.'),
					'error' => 'forbidden',
				],
				Http::STATUS_FORBIDDEN
			);
		}

		throw $exception;
	}//end afterException()
}//end class
