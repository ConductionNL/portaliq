<?php

/**
 * Portaliq Environment Users Settings Controller
 *
 * The staff settings for reading a client environment's users: the platform API
 * broker's address, token and timeout, the consent per environment and the
 * environment of each client organisation. Instance administrators only.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\EnvironmentUsersSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Reads and writes the environment users settings.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */
class EnvironmentUsersSettingsController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest                 $request  The request.
	 * @param EnvironmentUsersSettings $settings The settings.
	 */
	public function __construct(
		IRequest $request,
		private readonly EnvironmentUsersSettings $settings,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The settings, with the token only as whether one is stored.
	 *
	 * @return JSONResponse
	 *
	 * @auth admin-only Names the client environments and the broker; Nextcloud requires an administrator because no opt-out attribute is declared.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
	 */
	public function index(): JSONResponse {
		return new JSONResponse($this->settings->read());
	}//end index()

	/**
	 * Store the sent settings; 400 naming the refused fields, and nothing stored, when one is wrong.
	 *
	 * @return JSONResponse
	 *
	 * @auth admin-only Turns on reading a client environment's users and sets the broker token;
	 *       Nextcloud requires an administrator because no opt-out attribute is declared.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
	 */
	public function update(): JSONResponse {
		$data    = $this->request->getParams();
		$refused = $this->settings->write(data: $data);
		if ($refused !== []) {
			return new JSONResponse(['refused' => $refused], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse($this->settings->read());
	}//end update()
}//end class
