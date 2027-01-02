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
use OCA\Portaliq\Service\ClientTeamAccounts;
use OCA\Portaliq\Service\ClientTeamInviteMail;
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
		ClientTeamService::NO_SEAT            => Http::STATUS_CONFLICT,
		ClientTeamService::INVITED            => Http::STATUS_OK,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the bearer to a subject.
	 * @param PortalAccountService           $accounts Reads the acting account.
	 * @param ClientTeamAccounts             $roster   Reads the team and the open invitations.
	 * @param ClientTeamService              $team     Decides and writes the role change.
	 * @param ClientTeamInviteMail           $inviteMail Mails the invitation and reads the seat limit.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly ClientTeamAccounts $roster,
		private readonly ClientTeamService $team,
		private readonly ClientTeamInviteMail $inviteMail,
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

		$organisation = $context['clientOrganisation'];

		return new JSONResponse(
			data: (new ClientTeamRules())->teamView(
				team: $context['team'],
				limit: $this->inviteMail->knownSeatLimit(clientOrganisation: $organisation, account: $this->accountOf(context: $context)),
				invited: $this->roster->openInvitations(clientOrganisation: $organisation, organisation: $context['tenant']),
				actorRef: (string)($context['actor']['subjectRef'] ?? '')
			)
		);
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
		return $this->actOnTeam(
			call: fn (array $context): string => $this->team->changeRole(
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
		return $this->actOnTeam(
			call: fn (array $context): string => $this->team->withdraw(
				actor: $context['actor'],
				organisation: $context['clientOrganisation'],
				team: $context['team'],
				subject: $subjectRef,
				tenant: $context['tenant']
			)
		);
	}//end withdraw()

	/**
	 * Invite a colleague into the bearer's client team: gate, seat check, waiting account, mail.
	 *
	 * @param string $email The colleague's address.
	 * @param string $role  The role: administrator or member.
	 *
	 * @return JSONResponse `{result}` with 200, 401, 403, 409, 500 or 503 (mail not sent).
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function invite(string $email = '', string $role = ''): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			return new JSONResponse(data: ['result' => 'invalid_email'], statusCode: Http::STATUS_BAD_REQUEST);
		}

		return $this->invitedBy(context: $context, email: $email, role: $role);
	}//end invite()

	/**
	 * Resolve the request context, run one team action with it and answer with its result.
	 *
	 * @param callable $call Takes the context array and returns a ClientTeamService result code.
	 *
	 * @return JSONResponse The context failure, or the answer for the action's result.
	 */
	private function actOnTeam(callable $call): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		return $this->answer(result: $call($context));
	}//end actOnTeam()

	/**
	 * Invite an address into the team and mail the invitation.
	 *
	 * @param array<string, mixed> $context The bearer's context: actor, clientOrganisation, tenant and team.
	 * @param string               $email   A valid address.
	 * @param string               $role    The role offered.
	 *
	 * @return JSONResponse The answer, or 503 when the mail was not sent.
	 */
	private function invitedBy(array $context, string $email, string $role): JSONResponse {
		$organisation = $context['clientOrganisation'];
		$tenant       = $context['tenant'];
		$open         = $this->roster->openInvitations(clientOrganisation: $organisation, organisation: $tenant);
		$seats        = (count($context['team']) + $open);
		$invited      = $this->team->invite(
			actor: $context['actor'],
			invitation: [
				'organisation' => $organisation,
				'tenant' => $tenant,
				'email' => $email,
				'role' => $role,
				'seatsInUse' => $seats,
				'seatLimit' => $this->seatLimitOf(context: $context),
			]
		);
		if ($invited['result'] !== ClientTeamService::INVITED) {
			return $this->answer(result: $invited['result']);
		}

		return $this->mailInvitation(subjectRef: $invited['subjectRef']);
	}//end invitedBy()

	/**
	 * Send the invitation mail of an invited account and answer that it was invited.
	 *
	 * @param string $subjectRef The invited account.
	 *
	 * @return JSONResponse The invited answer, or 503 when the mail was not sent.
	 */
	private function mailInvitation(string $subjectRef): JSONResponse {
		if ($this->inviteMail->send(subjectRef: $subjectRef) === false) {
			return new JSONResponse(data: ['result' => 'mail_not_sent'], statusCode: Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return $this->answer(result: ClientTeamService::INVITED);
	}//end mailInvitation()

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
			'team' => $this->roster->team(clientOrganisation: $clientOrganisation, organisation: $tenant),
		];
	}//end context()

	/**
	 * The seats the acting account's client may fill.
	 *
	 * @param array<string, mixed> $context The request context from context().
	 *
	 * @return int
	 */
	private function seatLimitOf(array $context): int {
		return $this->inviteMail->seatLimit(clientOrganisation: $context['clientOrganisation'], account: $this->accountOf(context: $context));
	}//end seatLimitOf()

	/**
	 * The acting account's `subjectRef` and portal `organisation`, as the seat limit reads them.
	 *
	 * @param array<string, mixed> $context The request context from context().
	 *
	 * @return array<string, string>
	 */
	private function accountOf(array $context): array {
		return ['subjectRef' => (string)($context['actor']['subjectRef'] ?? ''), 'organisation' => (string)$context['tenant']];
	}//end accountOf()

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
