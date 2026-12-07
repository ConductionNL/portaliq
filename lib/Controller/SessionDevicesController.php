<?php

/**
 * Portaliq Session Devices Controller
 *
 * Where the signed-in person is signed in (board zuidwaard/PtAccount,
 * Inloggen en veiligheid): `GET /portal/api/session/devices` lists their live
 * sessions, `DELETE /portal/api/session/devices/{id}` signs one out and
 * `DELETE /portal/api/session/devices` signs out everywhere. The bearer is
 * the only credential; every row is checked to be theirs.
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
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/tasks.md#3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\OwnSessionsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The signed-in person's own sessions.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
 */
class SessionDevicesController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request  The request.
	 * @param PortalSessionServiceInterface $session  Resolves the bearer.
	 * @param OwnSessionsInterface          $sessions The person's own sessions.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalSessionServiceInterface $session,
		private readonly OwnSessionsInterface $sessions,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The person's live sessions, this one first.
	 *
	 * @return JSONResponse `{devices}`; 401 without a session; 503 when they cannot be read.
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function index(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$devices = $this->sessions->listFor(subject: $subject);
		if ($devices === null) {
			return new JSONResponse(['error' => 'unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new JSONResponse(['devices' => $devices]);
	}//end index()

	/**
	 * Sign one of the person's own sessions out.
	 *
	 * @param string $id The session's id from the list.
	 *
	 * @return JSONResponse `{signedOut: true}`; 401 without a session; 404 for an id that is not theirs.
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function destroy(string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->sessions->signOut(subject: $subject, id: trim($id)) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(['signedOut' => true]);
	}//end destroy()

	/**
	 * Sign the person out everywhere, this device included.
	 *
	 * @return JSONResponse `{revoked, complete}`; 401 without a session.
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function destroyAll(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse($this->sessions->signOutEverywhere(subject: $subject));
	}//end destroyAll()

	/**
	 * The session the bearer names, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	private function subject(): ?array {
		return $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
	}//end subject()
}//end class
