<?php

/**
 * Portaliq Client Sign-In Controller
 *
 * Answers the client administrator how their organisation signs in: the
 * identity provider, its e-mail domain and since when. The acting account and
 * its organisation come from the bearer, never from the request, and the
 * administrator role is checked on the server.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\ClientSignInLink;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The sign-in link of the client's organisation, for the client administrator.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */
class ClientSignInController extends Controller implements PortalProtected {

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the bearer.
	 * @param PortalAccountService           $accounts Finds the signed-in account.
	 * @param PortalOrganisationConfigService $orgConfig Reads the operator organisation's override.
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly PortalOrganisationConfigService $orgConfig,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * How the client's organisation signs in.
	 *
	 * @return JSONResponse The link, 401 without a session, 403 for anyone but an administrator.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(data: ['authenticated' => false], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$actor = $this->accounts->findBySubjectRef(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($actor === null) {
			return new JSONResponse(data: ['result' => 'forbidden'], statusCode: Http::STATUS_FORBIDDEN);
		}

		$organisation = (string)($actor['clientOrganisation'] ?? '');
		if ((new ClientTeamRules())->mayManage(actor: $actor, organisation: $organisation) === false) {
			return new JSONResponse(data: ['result' => 'forbidden'], statusCode: Http::STATUS_FORBIDDEN);
		}

		$presentation = $this->orgConfig->presentationFor(orgSlug: (string)($subject['organisation'] ?? ''));
		$overrides    = [];
		if ($presentation !== null) {
			$overrides = $presentation['overrides'];
		}

		return new JSONResponse(data: (new ClientSignInLink())->for(overrides: $overrides, clientOrganisation: $organisation));
	}//end show()
}//end class
