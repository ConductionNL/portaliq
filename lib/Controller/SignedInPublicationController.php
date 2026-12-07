<?php

/**
 * A publication for signed-in readers, read for the resident signed in on this portal.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Publication\PublicPublicationRead;
use OCA\Portaliq\Service\Publication\SignedInPublicationRead;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * GET /api/site/publications/{id}/signed-in, with the resident's portal bearer.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */
class SignedInPublicationController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request The request.
	 * @param PortalSessionServiceInterface $session Resolves the resident's bearer.
	 * @param SignedInPublicationRead       $reads   Reads the publication with the portal's key.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalSessionServiceInterface $session,
		private readonly SignedInPublicationRead $reads,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The publication, when the resident's session may read it.
	 *
	 * 401 without a valid portal bearer, 404 for anything the resident may not
	 * read (the same answer as a publication that does not exist), 200 with the
	 * publication and `Cache-Control: private, no-store` otherwise.
	 *
	 * @param string $id The publication id.
	 *
	 * @return JSONResponse The publication, or 401 / 404.
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(string $id): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$read = $this->reads->read(id: $id, subject: $subject);
		if ($read['status'] !== PublicPublicationRead::FOUND) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$response = new JSONResponse($read['body']);
		$response->addHeader('Cache-Control', 'private, no-store');

		return $response;
	}//end show()
}//end class
