<?php

/**
 * Portaliq Password Reset Controller
 *
 * "Vergeten?" on a portal's own sign-in page: a client asks for a fresh
 * set-password link by address and never meets the platform's staff
 * lost-password page. The link is Nextcloud's own set-password link, the one
 * a new account holder gets (ADR-005: the platform keeps the password).
 * Anonymous by design, so it does not carry the PortalProtected marker.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\BackgroundJob\PasswordResetRequestJob;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Service\Identity\PasswordSet;
use OCA\Portaliq\Service\Identity\PasswordSetAttempt;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
use OCP\AppFramework\Http\JSONResponse;
use OCP\BackgroundJob\IJobList;
use OCP\IRequest;

/**
 * Accepts a reset request and queues it.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- portal lookup, queue, password set and the HTTP types.
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
class PasswordResetController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest                 $request         The request.
	 * @param PortalResolverInterface  $portals         Resolves the portal being visited.
	 * @param RequestedPortalInterface $requestedPortal Names the portal the request is for.
	 * @param IJobList                 $jobs            Queues the lookup and the mail.
	 * @param PasswordSet              $passwordSet     Checks the link's token and sets the password.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly IJobList $jobs,
		private readonly PasswordSet $passwordSet,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Ask for a set-password link. Every accepted request gets the same
	 * answer and queues one job, known address or not.
	 *
	 * @param string $email The address as typed.
	 *
	 * @return JSONResponse `{sent: true}`, 404 when the portal offers no account way in, 400 for a malformed address.
	 *
	 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 3600)]
	#[UserRateLimit(limit: 10, period: 3600)]
	public function request(string $email = ''): JSONResponse {
		$site = $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request));
		if ($site === null || PortalAuthConfig::fromPortal(portal: $site)->offers(mode: 'nextcloud') === false) {
			return new JSONResponse(['error' => 'mode_not_offered'], Http::STATUS_NOT_FOUND);
		}

		$address = strtolower(trim($email));
		if ($address === '' || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
			return new JSONResponse(['error' => 'invalid_email'], Http::STATUS_BAD_REQUEST);
		}

		$this->jobs->add(PasswordResetRequestJob::class, ['portal' => (string)($site['slug'] ?? ''), 'address' => $address]);

		return new JSONResponse(['sent' => true]);
	}//end request()

	/**
	 * Set the new password from the mailed link. The link's account and token
	 * come from the portal page that read them out of the address.
	 *
	 * Reads `userId`, `token` and `password` from the request body.
	 *
	 * @return JSONResponse `{done: true}`; 404 when the portal offers no account way in;
	 *                       400 `invalid_link` for a bad or used link;
	 *                       422 `password_refused` when the platform's password rules refuse it.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 3600)]
	#[UserRateLimit(limit: 10, period: 3600)]
	public function set(): JSONResponse {
		$site = $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request));
		if ($site === null || PortalAuthConfig::fromPortal(portal: $site)->offers(mode: 'nextcloud') === false) {
			return new JSONResponse(['error' => 'mode_not_offered'], Http::STATUS_NOT_FOUND);
		}

		return $this->answerForOutcome(outcome: $this->passwordSet->apply(attempt: $this->readSetAttempt()));
	}//end set()

	/**
	 * Read the mailed link's account and token and the new password from the request.
	 *
	 * @return PasswordSetAttempt The values the set step works from.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	private function readSetAttempt(): PasswordSetAttempt {
		return new PasswordSetAttempt(
			userId: (string)$this->request->getParam('userId', ''),
			token: (string)$this->request->getParam('token', ''),
			password: (string)$this->request->getParam('password', '')
		);
	}//end readSetAttempt()

	/**
	 * Turn the outcome of the set step into its answer.
	 *
	 * @param string $outcome One of the PasswordSet outcome constants.
	 *
	 * @return JSONResponse `{done: true}`, or the error answer for the outcome.
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
	 */
	private function answerForOutcome(string $outcome): JSONResponse {
		if ($outcome === PasswordSet::INVALID) {
			return new JSONResponse(['error' => 'invalid_link'], Http::STATUS_BAD_REQUEST);
		}

		if ($outcome === PasswordSet::REFUSED) {
			return new JSONResponse(['error' => 'password_refused'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		return new JSONResponse(['done' => true]);
	}//end answerForOutcome()
}//end class
