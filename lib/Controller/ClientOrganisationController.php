<?php

/**
 * Portaliq ClientOrganisationController
 *
 * Lists the organisations a signed-in person is a contact of and switches the
 * one their client account reads (client-organisation-switch). The person and
 * the portal come from the bearer and the request only; the server checks a
 * choice against the person's own organisations.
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
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Identity\ClientAccountAtPortal;
use OCA\Portaliq\Service\Identity\ClientOrganisationSwitch;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use RuntimeException;

/**
 * Serves the organisation switch of a person at several clients.
 *
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */
class ClientOrganisationController extends Controller implements PortalProtected {

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the bearer to a subject.
	 * @param PortalAccountService           $accounts Reads the signed-in account.
	 * @param PortalResolverInterface        $portals  Resolves the portal of the request, for its client link.
	 * @param ClientOrganisationSwitch       $switch   Lists and chooses the organisations.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly PortalResolverInterface $portals,
		private readonly ClientOrganisationSwitch $switch,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Make one of the bearer's organisations the one their account reads.
	 *
	 * @param string $clientId The client to read.
	 *
	 * @return JSONResponse `{organisations}` with 200, 403 for a client the
	 *                      person is no contact of, 500 when the choice was
	 *                      not stored, or 401 / 404 as `list`.
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function choose(string $clientId = ''): JSONResponse {
		$account = $this->signedInAccount();
		if ($account instanceof JSONResponse) {
			return $account;
		}

		$account = $this->chosen(account: $account, clientId: trim($clientId));
		if ($account instanceof JSONResponse) {
			return $account;
		}

		return new JSONResponse(data: ['organisations' => $this->switch->organisations(who: $this->atPortal(account: $account))]);
	}//end choose()

	/**
	 * The account after the switch, or why it did not switch: 403 for a
	 * client the person is no contact of, 500 when the choice was not stored.
	 *
	 * @param array<string, mixed> $account  The signed-in account.
	 * @param string               $clientId The client to read.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function chosen(array $account, string $clientId): array|JSONResponse {
		try {
			$account = $this->switch->choose(who: $this->atPortal(account: $account), clientId: $clientId);
		} catch (RuntimeException) {
			return new JSONResponse(data: ['error' => 'not_stored'], statusCode: Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		return ($account ?? new JSONResponse(data: ['error' => 'not_your_organisation'], statusCode: Http::STATUS_FORBIDDEN));
	}//end chosen()

	/**
	 * The organisations the bearer is a contact of.
	 *
	 * @return JSONResponse `{organisations}` with 200, or 401 without a session, 404 without an account.
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function list(): JSONResponse {
		$account = $this->signedInAccount();
		if ($account instanceof JSONResponse) {
			return $account;
		}

		return new JSONResponse(data: ['organisations' => $this->switch->organisations(who: $this->atPortal(account: $account))]);
	}//end list()

	/**
	 * The bearer's account, or the response that says why there is none.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function signedInAccount(): array|JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(data: ['authenticated' => false], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($account === null) {
			return new JSONResponse(data: ['error' => 'not_found'], statusCode: Http::STATUS_NOT_FOUND);
		}

		return $account;
	}//end signedInAccount()

	/**
	 * The account with the portal of this request.
	 *
	 * @param array<string, mixed> $account The signed-in account.
	 *
	 * @return ClientAccountAtPortal
	 */
	private function atPortal(array $account): ClientAccountAtPortal {
		return new ClientAccountAtPortal(portal: ($this->portals->resolve(request: $this->request) ?? []), account: $account);
	}//end atPortal()
}//end class
