<?php

/**
 * Portaliq Portal Account Close Controller
 *
 * A clerk closes an active portal account with a reason, and every live
 * session of it is revoked (PortalAccountCloseHandler).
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
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\Identity\PortalAccountCloseHandler;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Closing an active portal account by staff.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest                  $request The request.
	 * @param PortalAccountCloseHandler $handler Decides and closes.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalAccountCloseHandler $handler,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row, and sign it out
	 * everywhere. Behind portal.provision (requireClerk), checked first.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed.
	 *
	 * @return JSONResponse The new status and the sessions revoked, or a refusal.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	#[NoAdminRequired]
	public function close(string $subjectRef, string $reason = ''): JSONResponse {
		$refusal = $this->requireClerk();
		if ($refusal !== null) {
			return $refusal;
		}

		$answer = $this->handler->close(subjectRef: $subjectRef, reason: $reason);

		return new JSONResponse(data: $answer['data'], statusCode: $answer['status']);
	}//end close()

	/**
	 * The refusal when the signed-in user does not hold portal.provision:
	 * 401 without a user, 403 without the action.
	 *
	 * @return JSONResponse|null The refusal, or null for a clerk who may.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	private function requireClerk(): ?JSONResponse {
		$refusal = $this->handler->refusal();
		if ($refusal === null) {
			return null;
		}

		if ($refusal['status'] === Http::STATUS_UNAUTHORIZED) {
			return new JSONResponse(data: $refusal['data'], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse(data: $refusal['data'], statusCode: Http::STATUS_FORBIDDEN);
	}//end requireClerk()
}//end class
