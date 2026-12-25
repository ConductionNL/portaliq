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
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\BackgroundJob\PasswordResetRequestJob;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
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
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
class PasswordResetController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest                 $request         The request.
	 * @param PortalResolverInterface  $portals         Resolves the portal being visited.
	 * @param RequestedPortalInterface $requestedPortal Names the portal the request is for.
	 * @param IJobList                 $jobs            Queues the lookup and the mail.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly IJobList $jobs,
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
	 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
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
}//end class
