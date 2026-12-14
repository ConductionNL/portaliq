<?php

/**
 * Portaliq Client Team Controller
 *
 * The client administrator changes the role of a person in their own team, or
 * withdraws their access.
 * The acting account and its organisation come from the bearer, never from
 * the request; the request names only the person and, for a role change, the new role.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\ClientTeamRules;
use OCA\Portaliq\Service\ClientTeamService;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Role change in the client's team, for the client administrator.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
 */
class ClientTeamController extends Controller implements PortalProtected {
	/**
	 * The HTTP status per outcome of the role change.
	 */
	private const STATUS = [
		ClientTeamService::CHANGED            => Http::STATUS_OK,
		ClientTeamService::FORBIDDEN          => Http::STATUS_FORBIDDEN,
		ClientTeamService::NOT_FOUND          => Http::STATUS_NOT_FOUND,
		ClientTeamService::LAST_ADMINISTRATOR => Http::STATUS_CONFLICT,
		ClientTeamService::FAILED             => Http::STATUS_INTERNAL_SERVER_ERROR,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the bearer to a subject.
	 * @param PortalAccountService           $accounts Reads the acting account and the team.
	 * @param ClientTeamService              $team     Decides and writes the role change.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly ClientTeamService $team,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The bearer's client team with roles, last activity and seats; for the client administrator only.
	 *
	 * @return JSONResponse `{people, seats}` with 200, or `{result}` with 401 or 403.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function list(): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		if ((new ClientTeamRules())->mayManage(actor: $context['actor'], organisation: $context['clientOrganisation']) === false) {
			return $this->answer(result: ClientTeamService::FORBIDDEN);
		}

		return new JSONResponse(data: (new ClientTeamRules())->teamView(team: $context['team'], limit: null));
	}//end list()

	/**
	 * Change the role of one person in the bearer's client team.
	 *
	 * @param string $subjectRef The person changed.
	 * @param string $role       The new role: administrator or member.
	 *
	 * @return JSONResponse `{result}` with 200, 401, 403, 404, 409 or 500.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function changeRole(string $subjectRef, string $role = ''): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		return $this->answer(
			result: $this->team->changeRole(
				actor: $context['actor'],
				organisation: $context['clientOrganisation'],
				team: $context['team'],
				subject: $subjectRef,
				newRole: $role
			)
		);
	}//end changeRole()

	/**
	 * Withdraw one person's access to the bearer's client team; their sessions end.
	 *
	 * @param string $subjectRef The person withdrawn.
	 *
	 * @return JSONResponse `{result}` with 200, 401, 403, 404, 409 or 500.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function withdraw(string $subjectRef): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		return $this->answer(
			result: $this->team->withdraw(
				actor: $context['actor'],
				organisation: $context['clientOrganisation'],
				team: $context['team'],
				subject: $subjectRef,
				tenant: $context['tenant']
			)
		);
	}//end withdraw()

	/**
	 * The acting account, its client organisation, the tenant and the team, all from the bearer.
	 *
	 * @return array{actor: array<string, mixed>, clientOrganisation: string, tenant: string, team: list<array<string, mixed>>}|JSONResponse
	 */
	private function context(): array|JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(data: ['authenticated' => false], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$actor = $this->accounts->findBySubjectRef(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($actor === null) {
			return $this->answer(result: ClientTeamService::FORBIDDEN);
		}

		$clientOrganisation = (string)($actor['clientOrganisation'] ?? '');
		$tenant = (string)($subject['organisation'] ?? '');

		return [
			'actor' => $actor,
			'clientOrganisation' => $clientOrganisation,
			'tenant' => $tenant,
			'team' => $this->accounts->clientTeam(clientOrganisation: $clientOrganisation, organisation: $tenant),
		];
	}//end context()

	/**
	 * The response for an outcome.
	 *
	 * @param string $result One of ClientTeamService's outcomes.
	 *
	 * @return JSONResponse
	 */
	private function answer(string $result): JSONResponse {
		return new JSONResponse(data: ['result' => $result], statusCode: self::STATUS[$result]);
	}//end answer()
}//end class
