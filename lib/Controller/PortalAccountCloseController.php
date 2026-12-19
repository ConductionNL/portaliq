<?php

/**
 * Portaliq Portal Account Close Controller
 *
 * Staff close an active portal account with a reason and sign it out
 * everywhere (REQ-ISA-012), behind the ADR-023 action `portal.provision`;
 * never reachable from the portal itself.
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
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Close an active portal account.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest      $request The request.
	 * @param AccountClosing $closing The clerk check and the close.
	 */
	public function __construct(
		IRequest $request,
		private readonly AccountClosing $closing,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row, and sign it out
	 * everywhere. Behind the same right as withdrawing a pending one.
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
		return $this->closing->close(subjectRef: $subjectRef, reason: $reason);
	}//end close()
}//end class
