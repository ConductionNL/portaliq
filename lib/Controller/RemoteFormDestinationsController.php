<?php

/**
 * The administrator's allowlist of remote form destinations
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\Intake\RemoteFormDestinations;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Reads and stores which remote instances a site form may post to. Instance
 * administrators only: the methods carry no NoAdminRequired attribute.
 *
 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
 */
class RemoteFormDestinationsController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest               $request The request.
	 * @param RemoteFormDestinations $remotes The allowlist.
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly RemoteFormDestinations $remotes,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The allowed remotes, name to base address.
	 *
	 * @return JSONResponse
	 *
	 * @auth admin-only the allowlist decides where visitor answers are posted, so only an instance administrator may read or change it
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function index(): JSONResponse {
		return new JSONResponse(['remotes' => (object)$this->remotes->all()]);
	}//end index()

	/**
	 * Store the allowed remotes; entries that are not a name with a plain
	 * https base address are refused with a 422 and nothing is stored.
	 *
	 * @return JSONResponse
	 *
	 * @auth admin-only the allowlist decides where visitor answers are posted, so only an instance administrator may read or change it
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function update(): JSONResponse {
		$remotes = $this->request->getParam(key: 'remotes', default: null);
		if (is_array($remotes) === false) {
			return new JSONResponse(['error' => 'remotes must be an object of name to https base address'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$refused = array_diff_key($remotes, $this->remotes->accepted(remotes: $remotes));
		if ($refused !== []) {
			return new JSONResponse(
				['error' => 'not a name with a plain https base address', 'refused' => array_map('strval', array_keys($refused))],
				Http::STATUS_UNPROCESSABLE_ENTITY
			);
		}

		return new JSONResponse(['remotes' => (object)$this->remotes->store(remotes: $remotes)]);
	}//end update()
}//end class
