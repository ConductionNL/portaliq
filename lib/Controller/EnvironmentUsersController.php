<?php

/**
 * Portaliq Environment Users Controller
 *
 * The users page of a client environment over HTTP: the list with its counts,
 * licence revoke and guest invite, for the client administrator only. The
 * environment is read through the platform API broker and only with its consent.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\EnvironmentUsersActions;
use OCA\Portaliq\Service\EnvironmentUsersBroker;
use OCA\Portaliq\Service\EnvironmentUsersConsent;
use OCA\Portaliq\Service\EnvironmentUsersView;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Environment users for the client administrator.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */
class EnvironmentUsersController extends Controller implements PortalProtected {
	/**
	 * The HTTP status of each action result.
	 */
	private const STATUS = [
		EnvironmentUsersActions::DONE      => Http::STATUS_OK,
		EnvironmentUsersActions::FORBIDDEN => Http::STATUS_FORBIDDEN,
		EnvironmentUsersActions::INVALID   => Http::STATUS_BAD_REQUEST,
		EnvironmentUsersActions::FAILED    => Http::STATUS_BAD_GATEWAY,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request  The request.
	 * @param BearerSessionResolverInterface $session  Resolves the portal bearer.
	 * @param PortalAccountService           $accounts Finds the acting account.
	 * @param EnvironmentUsersConsent        $consent  Names the client's environment.
	 * @param EnvironmentUsersBroker         $broker   Reads the environment's users.
	 * @param EnvironmentUsersActions        $actions  Revokes licences and invites guests.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly EnvironmentUsersConsent $consent,
		private readonly EnvironmentUsersBroker $broker,
		private readonly EnvironmentUsersActions $actions,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * GET /portal/api/team/environment/users: the users, optionally of one group, with their counts.
	 *
	 * Without consent the answer says so and the page keeps its ticket notice; a broker that does
	 * not answer is 503 with no list and no actions.
	 *
	 * @param string $group The group to filter on; empty for every user.
	 *
	 * @return JSONResponse `{state, users, counts, actions}` with 200, 401, 403 or 503.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-not-shown-when-the-environment-cannot-be-reached-req-cou-010
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function list(string $group = ''): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		$read = $this->broker->users(environment: $context['environment'], group: $group);
		if ($read['state'] === EnvironmentUsersBroker::STATE_UNAVAILABLE) {
			return new JSONResponse(data: ['state' => $read['state'], 'users' => [], 'actions' => false], statusCode: Http::STATUS_SERVICE_UNAVAILABLE);
		}

		$actions = $read['state'] === EnvironmentUsersBroker::STATE_READ;
		$counts  = (new EnvironmentUsersView())->counts(users: $read['users'], now: time());

		return new JSONResponse(data: ['state' => $read['state'], 'users' => $read['users'], 'counts' => $counts, 'actions' => $actions]);
	}//end list()

	/**
	 * POST /portal/api/team/environment/licences/revoke: revoke the licences of the given users.
	 *
	 * @param list<string> $userIds  The users whose licence goes.
	 * @param int          $licensed The licences in use before the revoke, as the page counted them.
	 *
	 * @return JSONResponse `{result, revoked, nextMonth}` with 200, 401, 403 or 502.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function revokeLicences(array $userIds = [], int $licensed = 0): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		$ids    = array_values(array_filter(array_map('strval', $userIds), static fn (string $id): bool => $id !== ''));
		$result = $this->actions->revokeLicences(
			actor: $context['actor'],
			organisation: $context['clientOrganisation'],
			environment: $context['environment'],
			userIds: $ids,
			licensed: $licensed
		);

		return new JSONResponse(data: $result, statusCode: self::STATUS[$result['result']]);
	}//end revokeLicences()

	/**
	 * POST /portal/api/team/environment/guests: invite a guest from another organisation.
	 *
	 * @param string $email The guest's address.
	 * @param string $name  The guest's name.
	 *
	 * @return JSONResponse `{result}` with 200, 400, 401, 403 or 502.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-user-or-a-guest-to-the-environment-req-cou-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function inviteGuest(string $email = '', string $name = ''): JSONResponse {
		$context = $this->context();
		if ($context instanceof JSONResponse) {
			return $context;
		}

		$result = $this->actions->inviteGuest(
			actor: $context['actor'],
			organisation: $context['clientOrganisation'],
			environment: $context['environment'],
			email: trim($email),
			name: $name
		);

		return new JSONResponse(data: ['result' => $result], statusCode: self::STATUS[$result]);
	}//end inviteGuest()

	/**
	 * The acting account, its client organisation and environment; or the 401 or 403 answer.
	 *
	 * Only a client administrator gets past here, so a member never reaches the broker.
	 *
	 * @return array{actor: array<string, mixed>, clientOrganisation: string, environment: string}|JSONResponse
	 */
	private function context(): array|JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(data: ['authenticated' => false], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$actor        = $this->accounts->findBySubjectRef(subjectRef: (string) ($subject['subjectRef'] ?? ''));
		$organisation = (string) ($actor['clientOrganisation'] ?? '');
		if ($actor === null || $this->actions->mayManage(actor: $actor, organisation: $organisation) === false) {
			return new JSONResponse(data: ['result' => EnvironmentUsersActions::FORBIDDEN], statusCode: Http::STATUS_FORBIDDEN);
		}

		return [
			'actor'              => $actor,
			'clientOrganisation' => $organisation,
			'environment'        => $this->consent->environmentOf(clientOrganisation: $organisation),
		];
	}//end context()
}//end class
